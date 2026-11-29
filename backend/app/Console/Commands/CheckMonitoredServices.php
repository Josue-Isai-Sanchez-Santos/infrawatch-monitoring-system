<?php

namespace App\Console\Commands;

use App\Events\DashboardUpdated;
use App\Jobs\SendTelegramAlert;
use App\Models\Alert;
use App\Models\MonitoredService;
use App\Models\ServiceCheck;
use App\Services\TcpServiceChecker;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class CheckMonitoredServices extends Command
{
    protected $signature = 'monitor:services';

    protected $description = 'Check monitored services availability by testing TCP ports';

    public function handle(TcpServiceChecker $tcpServiceChecker): int
    {
        // Bloqueo común para la ejecución del Scheduler y los jobs manuales.
        // El almacén database se comparte entre contenedores, a diferencia de array.
        $lock = Cache::store('database')->lock('infrawatch:tcp-services', 900);

        if (! $lock->get()) {
            $this->warn('Hay otro chequeo TCP en curso. Se omite esta ejecución.');

            return self::SUCCESS;
        }

        try {
            return $this->checkServices($tcpServiceChecker);
        } finally {
            $lock->release();
        }
    }

    private function checkServices(TcpServiceChecker $tcpServiceChecker): int
    {
        $services = MonitoredService::with('host')->get();

        if ($services->isEmpty()) {
            $this->warn('No monitored services found.');

            return self::SUCCESS;
        }

        $this->info('Checking monitored services...');

        foreach ($services as $service) {
            // InfraWatch solo admite comprobaciones TCP.
            if ($service->protocol !== 'tcp') {
                $this->warn(
                    "Servicio omitido: {$service->name}. "
                    ."Protocolo no soportado: {$service->protocol}."
                );

                continue;
            }

            $host = $service->host;

            if (! $host) {
                $this->warn("Service {$service->name} has no host assigned.");

                continue;
            }

            $ip = $host->ip_address;
            $port = (int) $service->port;

            $result = $tcpServiceChecker->check($ip, $port);
            $responseTimeMs = $result['response_time_ms'];

            if ($result['reachable']) {
                $status = 'online';
                $message = "Service {$service->name} is reachable on {$ip}:{$port}.";
                $this->info("[ONLINE] {$host->name} - {$service->name} ({$ip}:{$port})");
            } else {
                $status = 'offline';
                $message = "Service {$service->name} is not reachable on {$ip}:{$port}. Error: {$result['error']}";
                $this->error("[OFFLINE] {$host->name} - {$service->name} ({$ip}:{$port})");
            }

            ServiceCheck::create([
                'monitored_service_id' => $service->id,
                'status' => $status,
                'response_time_ms' => $responseTimeMs,
                'message' => $message,
                'checked_at' => Carbon::now(),
            ]);

            $service->update([
                'status' => $status,
                'last_checked_at' => Carbon::now(),
            ]);

            // No modificar monitored_hosts.status ni last_seen_at;
            // esos datos corresponden al agente Python.
            if ($status === 'offline') {
                $alert = Alert::firstOrCreate(
                    [
                        'monitored_service_id' => $service->id,
                        'status' => 'open',
                        'type' => 'service_down',
                    ],
                    [
                        'monitored_host_id' => $host->id,
                        'severity' => 'critical',
                        'title' => "Servicio caído: {$service->name}",
                        'message' => $message,
                        'triggered_at' => Carbon::now(),
                    ]
                );

                if ($alert->wasRecentlyCreated && config('services.telegram.enabled')) {
                    SendTelegramAlert::dispatch($alert->id, 'created');
                }
            }

            if ($status === 'online') {
                $openAlerts = Alert::query()
                    ->where('monitored_service_id', $service->id)
                    ->where('type', 'service_down')
                    ->where('status', 'open')
                    ->get();

                foreach ($openAlerts as $openAlert) {
                    $openAlert->update([
                        'status' => 'resolved',
                        'resolved_at' => Carbon::now(),
                    ]);

                    if (config('services.telegram.enabled')) {
                        SendTelegramAlert::dispatch($openAlert->id, 'resolved');
                    }
                }
            }
        }

        $this->info('Service check completed.');

        DashboardUpdated::dispatch(
            type: 'services_checked',
            message: 'Chequeo TCP finalizado.'
        );

        return self::SUCCESS;
    }
}

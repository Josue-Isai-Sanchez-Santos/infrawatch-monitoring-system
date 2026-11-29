<?php

namespace Tests\Feature;

use App\Events\DashboardUpdated;
use App\Jobs\RunTcpMonitoring;
use App\Models\MonitoredHost;
use App\Models\MonitoredService;
use App\Models\ServiceCheck;
use App\Services\TcpServiceChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TcpMonitoringQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_executes_tcp_monitoring_with_a_fake_checker(): void
    {
        Event::fake([DashboardUpdated::class]);
        config(['services.telegram.enabled' => false]);

        $service = $this->makeService();

        $this->mock(TcpServiceChecker::class)
            ->shouldReceive('check')
            ->once()
            ->with('192.0.2.50', 1234)
            ->andReturn([
                'reachable' => true,
                'response_time_ms' => 3,
                'error' => null,
            ]);

        (new RunTcpMonitoring)->handle();

        $this->assertDatabaseHas('service_checks', [
            'monitored_service_id' => $service->id,
            'status' => 'online',
        ]);
        $this->assertSame(1, ServiceCheck::query()->count());
    }

    public function test_manual_and_scheduled_checks_share_an_atomic_lock(): void
    {
        $service = $this->makeService();
        $lock = Cache::store('database')->lock('infrawatch:tcp-services', 900);

        $this->assertTrue($lock->get());

        try {
            // Esta ejecución debe omitir la conexión de red: el lock está ocupado.
            $this->artisan('monitor:services')->assertSuccessful();
            $this->assertDatabaseMissing('service_checks', [
                'monitored_service_id' => $service->id,
            ]);
        } finally {
            $lock->release();
        }
    }

    private function makeService(): MonitoredService
    {
        $host = MonitoredHost::create([
            'name' => 'Test monitoring host',
            'hostname' => 'test-monitoring-host',
            'ip_address' => '192.0.2.50',
            'host_type' => 'server',
            'status' => 'online',
        ]);

        return MonitoredService::create([
            'monitored_host_id' => $host->id,
            'name' => 'Test TCP service',
            'port' => 1234,
            'protocol' => 'tcp',
            'status' => 'unknown',
        ]);
    }
}

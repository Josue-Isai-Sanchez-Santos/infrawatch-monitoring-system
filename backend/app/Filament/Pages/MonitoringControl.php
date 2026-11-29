<?php

namespace App\Filament\Pages;

use App\Models\MonitoredHost;
use App\Models\ServiceCheck;
use App\Services\ManualTcpMonitoringDispatcher;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MonitoringControl extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-command-line';

    protected static ?string $navigationLabel = 'Control de Monitoreo';

    protected static ?string $title = 'Control de Monitoreo';

    protected static ?string $navigationGroup = 'InfraWatch';

    protected static string $view = 'filament.pages.monitoring-control';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run_tcp_once')
                ->label('Solicitar chequeo TCP')
                ->icon('heroicon-o-bolt')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Solicitar chequeo TCP manual')
                ->modalDescription('Se enviará un trabajo a la cola de monitoreo. Docker lo ejecutará sin iniciar otro Scheduler.')
                ->action(fn () => $this->queueTcpCheck()),
        ];
    }

    public function queueTcpCheck(): void
    {
        // La autorización debe aplicarse también en el servidor:
        // ocultar botones nunca sustituye comprobar permisos.
        abort_unless(static::canAccess(), 403);

        if (! app(ManualTcpMonitoringDispatcher::class)->request()) {
            Notification::make()
                ->title('No se agregó otro chequeo')
                ->body('Ya existe una solicitud pendiente o se está procesando otra solicitud.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('Chequeo TCP solicitado')
            ->body('El trabajo se agregó a la cola monitoring; su ejecución es asíncrona.')
            ->success()
            ->send();
    }

    /**
     * Estas métricas son indicios de actividad, NO una prueba de que los
     * contenedores estén en ejecución. El estado real se consulta con Compose.
     *
     * @return array{hosts: int, recent_agents: int, last_check: ?string}
     */
    public function getMonitoringSummary(): array
    {
        $lastCheck = ServiceCheck::query()
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->first();

        return [
            'hosts' => MonitoredHost::query()->count(),
            'recent_agents' => MonitoredHost::query()
                ->where('last_seen_at', '>=', now()->subMinutes(5))
                ->count(),
            'last_check' => $lastCheck?->checked_at?->format('Y-m-d H:i:s'),
        ];
    }
}

<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Ejecuta un chequeo manual sin bloquear la petición Livewire.
 * El worker dedicado usa la cola monitoring y timeout prolongado.
 */
class RunTcpMonitoring implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 880;

    public bool $failOnTimeout = true;

    public function __construct()
    {
        $this->onConnection('database');
        $this->onQueue('monitoring');
    }

    public function handle(): void
    {
        $exitCode = Artisan::call('monitor:services');

        if ($exitCode !== 0) {
            throw new RuntimeException('Manual TCP monitoring command failed.');
        }
    }
}

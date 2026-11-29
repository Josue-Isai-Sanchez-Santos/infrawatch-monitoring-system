<?php

namespace App\Services;

use App\Jobs\RunTcpMonitoring;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

class ManualTcpMonitoringDispatcher
{
    public function request(): bool
    {
        // The existence check and insert must use the same database transaction.
        $connection = DB::connection();
        $queueDatabase = config('queue.connections.database.connection') ?: $connection->getName();

        if ($queueDatabase !== $connection->getName()) {
            throw new RuntimeException('Monitoring queue must share the application database.');
        }

        if (config('queue.connections.database.after_commit')) {
            throw new RuntimeException('Monitoring queue requires immediate transactional insertion.');
        }

        return app(MonitoringLock::class)->run(
            MonitoringLock::REQUEST,
            function () use ($connection): bool {
                $table = config('queue.connections.database.table', 'jobs');

                // Includes reserved/running jobs and jobs waiting for a worker.
                if ($connection->table($table)->where('queue', 'monitoring')->exists()) {
                    return false;
                }

                Queue::connection('database')->push(new RunTcpMonitoring, '', 'monitoring');

                return true;
            },
            fn (): bool => false
        );
    }
}

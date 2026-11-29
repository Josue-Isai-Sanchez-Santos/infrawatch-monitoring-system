<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class MonitoringLock
{
    public const TCP = 'infrawatch:tcp-services';

    public const REQUEST = 'infrawatch:tcp-request';

    public const NAMESPACE_ID = 220220;

    public const TCP_ID = 1;

    public const REQUEST_ID = 2;

    public function run(string $name, Closure $callback, Closure $onBusy): mixed
    {
        $id = match ($name) {
            self::TCP => self::TCP_ID,
            self::REQUEST => self::REQUEST_ID,
            default => throw new InvalidArgumentException('Unknown monitoring lock.'),
        };

        $connection = DB::connection();

        if ($connection->getDriverName() === 'pgsql') {
            // Transaction-scoped lock: no lease expiration during the cycle.
            // The transaction also prevents reconnect-and-retry of individual writes.
            return $connection->transaction(function () use ($connection, $id, $callback, $onBusy) {
                $result = $connection->selectOne(
                    'SELECT CASE WHEN pg_try_advisory_xact_lock(CAST(? AS integer), CAST(? AS integer)) THEN 1 ELSE 0 END AS acquired',
                    [self::NAMESPACE_ID, $id],
                    false
                );

                return (int) $result->acquired === 1 ? $callback() : $onBusy();
            }, 1);
        }

        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Monitoring requires PostgreSQL or SQLite for local tests.');
        }

        // SQLite compatibility for tests; not a production concurrency guarantee.
        $lock = Cache::store('database')->lock($name, $name === self::TCP ? 900 : 30);

        if (! $lock->get()) {
            return $onBusy();
        }

        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }
}

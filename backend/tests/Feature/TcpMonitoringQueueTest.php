<?php

namespace Tests\Feature;

use App\Events\DashboardUpdated;
use App\Jobs\RunTcpMonitoring;
use App\Models\MonitoredHost;
use App\Models\MonitoredService;
use App\Models\ServiceCheck;
use App\Services\ManualTcpMonitoringDispatcher;
use App\Services\MonitoringLock;
use App\Services\TcpServiceChecker;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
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
        $this->mock(TcpServiceChecker::class)->shouldReceive('check')->never();

        $assertBlocked = function () use ($service): void {
            $this->artisan('monitor:services')->assertSuccessful();
            (new RunTcpMonitoring)->handle();
            $this->assertDatabaseMissing('service_checks', [
                'monitored_service_id' => $service->id,
            ]);
        };

        if (DB::connection()->getDriverName() === 'pgsql') {
            $peer = $this->peerConnection();
            $peer->beginTransaction();

            try {
                $peer->selectOne('SELECT pg_advisory_xact_lock(?, ?)', [MonitoringLock::NAMESPACE_ID, MonitoringLock::TCP_ID]);
                $assertBlocked();
            } finally {
                $peer->rollBack();
                DB::purge('monitoring_peer');
            }

            return;
        }

        $lock = Cache::store('database')->lock(MonitoringLock::TCP, 900);
        $this->assertTrue($lock->get());

        try {
            $assertBlocked();
        } finally {
            $lock->release();
        }
    }

    public function test_manual_requests_are_not_duplicated_in_database_queue(): void
    {
        $dispatcher = app(ManualTcpMonitoringDispatcher::class);

        $this->assertTrue($dispatcher->request());
        $this->assertFalse($dispatcher->request());
        $this->assertSame(1, DB::table('jobs')->where('queue', 'monitoring')->count());

        DB::table('jobs')->where('queue', 'monitoring')->update(['reserved_at' => now()->timestamp]);
        $this->assertFalse($dispatcher->request());
        $this->assertSame(1, DB::table('jobs')->where('queue', 'monitoring')->count());
    }

    public function test_concurrent_request_is_rejected_while_dispatch_lock_is_held(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $lock = Cache::store('database')->lock(MonitoringLock::REQUEST, 30);
            $this->assertTrue($lock->get());

            try {
                $this->assertFalse(app(ManualTcpMonitoringDispatcher::class)->request());
                $this->assertDatabaseMissing('jobs', ['queue' => 'monitoring']);
            } finally {
                $lock->release();
            }

            return;
        }

        $peer = $this->peerConnection();
        $peer->beginTransaction();

        try {
            $peer->selectOne('SELECT pg_advisory_xact_lock(?, ?)', [MonitoringLock::NAMESPACE_ID, MonitoringLock::REQUEST_ID]);
            $this->assertFalse(app(ManualTcpMonitoringDispatcher::class)->request());
            $this->assertDatabaseMissing('jobs', ['queue' => 'monitoring']);
        } finally {
            $peer->rollBack();
            DB::purge('monitoring_peer');
        }
    }

    public function test_execution_lock_is_released_after_exception(): void
    {
        try {
            app(MonitoringLock::class)->run(
                MonitoringLock::TCP,
                fn () => throw new RuntimeException('Simulated failure'),
                fn () => $this->fail('Unexpected occupied lock')
            );
            $this->fail('Expected simulated failure');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated failure', $exception->getMessage());
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            $peer = $this->peerConnection();
            $peer->beginTransaction();

            try {
                $result = $peer->selectOne('SELECT CASE WHEN pg_try_advisory_xact_lock(?, ?) THEN 1 ELSE 0 END AS acquired', [MonitoringLock::NAMESPACE_ID, MonitoringLock::TCP_ID]);
                $this->assertSame(1, (int) $result->acquired);
            } finally {
                $peer->rollBack();
                DB::purge('monitoring_peer');
            }

            return;
        }

        $lock = Cache::store('database')->lock(MonitoringLock::TCP, 900);
        $this->assertTrue($lock->get());
        $lock->release();
    }

    private function peerConnection(): Connection
    {
        config(['database.connections.monitoring_peer' => config('database.connections.'.DB::getDefaultConnection())]);

        return DB::connection('monitoring_peer');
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

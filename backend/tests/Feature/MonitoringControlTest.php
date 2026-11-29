<?php

namespace Tests\Feature;

use App\Filament\Pages\MonitoringControl;
use App\Jobs\RunTcpMonitoring;
use App\Models\MonitoredHost;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MonitoringControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_can_access_monitoring_control_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(MonitoringControl::getUrl())
            ->assertOk()
            ->assertSee('Control de Monitoreo');
    }

    public function test_technician_cannot_access_monitoring_control_page(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);

        $this->actingAs($technician)
            ->get(MonitoringControl::getUrl())
            ->assertForbidden();
    }

    public function test_observer_cannot_access_monitoring_control_page(): void
    {
        $observer = User::factory()->create(['role' => 'observer']);

        $this->actingAs($observer)
            ->get(MonitoringControl::getUrl())
            ->assertForbidden();
    }

    public function test_admin_can_queue_manual_tcp_monitoring_from_filament_action(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(MonitoringControl::class)
            ->callAction('run_tcp_once')
            ->assertHasNoActionErrors();

        Queue::assertPushed(RunTcpMonitoring::class, function (RunTcpMonitoring $job): bool {
            return $job->connection === 'database'
                && $job->queue === 'monitoring'
                && $job->tries === 1;
        });
    }

    public function test_legacy_process_launch_buttons_are_removed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(MonitoringControl::class)
            ->assertActionExists('run_tcp_once')
            ->assertActionDoesNotExist('start_tcp_auto')
            ->assertActionDoesNotExist('stop_tcp_auto')
            ->assertActionDoesNotExist('start_agent_auto')
            ->assertActionDoesNotExist('stop_agent_auto')
            ->assertActionDoesNotExist('run_agent_once');
    }

    public function test_direct_attempt_by_observer_does_not_enqueue_a_job(): void
    {
        Queue::fake();
        $observer = User::factory()->create(['role' => 'observer']);
        $this->actingAs($observer);

        try {
            app(MonitoringControl::class)->queueTcpCheck();
            $this->fail('Observer must not be able to request a TCP check.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        Queue::assertNothingPushed();
    }

    public function test_summary_counts_recent_agents_without_reading_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MonitoredHost::create([
            'name' => 'Agent recently connected',
            'hostname' => 'recent',
            'ip_address' => '192.0.2.40',
            'host_type' => 'server',
            'status' => 'online',
            'last_seen_at' => now()->subMinute(),
        ]);
        MonitoredHost::create([
            'name' => 'Agent stale',
            'hostname' => 'stale',
            'ip_address' => '192.0.2.41',
            'host_type' => 'server',
            'status' => 'offline',
            'last_seen_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($admin);
        $component = app(MonitoringControl::class);
        $summary = $component->getMonitoringSummary();

        $this->assertSame(2, $summary['hosts']);
        $this->assertSame(1, $summary['recent_agents']);
        $this->assertNull($summary['last_check']);
    }
}

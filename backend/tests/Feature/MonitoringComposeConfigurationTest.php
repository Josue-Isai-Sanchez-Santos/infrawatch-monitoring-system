<?php

namespace Tests\Feature;

use Tests\TestCase;

class MonitoringComposeConfigurationTest extends TestCase
{
    public function test_docker_compose_has_dedicated_scheduler_and_monitoring_worker(): void
    {
        $compose = file_get_contents(base_path('docker-compose.yml'));

        $this->assertIsString($compose);
        $this->assertStringContainsString('  scheduler:', $compose);
        $this->assertStringContainsString('  monitoring-worker:', $compose);
        $this->assertStringContainsString('--queue=monitoring', $compose);
        $this->assertStringContainsString('DB_QUEUE_RETRY_AFTER: "960"', $compose);
        $this->assertStringContainsString('  init:', $compose);
        $this->assertSame(1, substr_count($compose, 'composer install'));
        $this->assertSame(6, substr_count($compose, 'condition: service_completed_successfully'));
        $this->assertStringContainsString('127.0.0.1:5432:5432', $compose);
    }

    public function test_web_page_does_not_manage_processes_or_docker_socket(): void
    {
        $php = file_get_contents(app_path('Filament/Pages/MonitoringControl.php'));
        $this->assertIsString($php);

        foreach (['nohup', 'kill -9', 'startTcpScheduler', 'startAgentAuto', 'Process::fromShellCommandline'] as $unsafePattern) {
            $this->assertStringNotContainsString($unsafePattern, $php);
        }

        $compose = file_get_contents(base_path('docker-compose.yml'));
        $this->assertStringNotContainsString('/var/run/docker.sock', $compose);
    }
}

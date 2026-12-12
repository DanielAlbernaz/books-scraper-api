<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_it_reports_every_service_as_up(): void
    {
        Redis::shouldReceive('connection->ping')->andReturn(true);
        $this->fakeWorker('running');

        $this->getJson('/up')
            ->assertOk()
            ->assertExactJson([
                'status' => 'up',
                'services' => ['database' => 'up', 'redis' => 'up', 'worker' => 'up'],
            ]);
    }

    public function test_it_is_degraded_when_the_worker_is_not_running(): void
    {
        Redis::shouldReceive('connection->ping')->andReturn(true);
        $this->fakeWorker('paused');

        $this->getJson('/up')
            ->assertOk()
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('services.worker', 'down');
    }

    public function test_it_is_down_when_the_database_or_redis_fails(): void
    {
        DB::shouldReceive('select')->andThrow(new RuntimeException('database unavailable'));
        Redis::shouldReceive('connection->ping')->andThrow(new RuntimeException('redis unavailable'));
        $this->fakeWorker('running');

        $this->getJson('/up')
            ->assertServiceUnavailable()
            ->assertJsonPath('status', 'down')
            ->assertJsonPath('services.database', 'down')
            ->assertJsonPath('services.redis', 'down');
    }

    private function fakeWorker(string $status): void
    {
        $this->mock(MasterSupervisorRepository::class)
            ->shouldReceive('all')
            ->andReturn([(object) ['status' => $status]]);
    }
}

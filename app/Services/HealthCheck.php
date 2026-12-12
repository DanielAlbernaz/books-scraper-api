<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

class HealthCheck
{
    public function __construct(private readonly MasterSupervisorRepository $supervisors) {}

    public function services(): array
    {
        return [
            'database' => $this->probe(function (): bool {
                DB::select('select 1');

                return true;
            }),
            'redis' => $this->probe(function (): bool {
                Redis::connection()->ping();

                return true;
            }),
            'worker' => $this->probe(fn (): bool => collect($this->supervisors->all())
                ->contains(fn (object $supervisor): bool => $supervisor->status === 'running')),
        ];
    }

    private function probe(callable $check): bool
    {
        try {
            return $check();
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

<?php

namespace App\Enums;

enum ScrapeStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Running;
    }
}

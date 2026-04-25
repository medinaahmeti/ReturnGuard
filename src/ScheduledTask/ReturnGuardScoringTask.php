<?php

declare(strict_types=1);

namespace ReturnGuard\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class ReturnGuardScoringTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'return_guard.scoring';
    }

    public static function getDefaultInterval(): int
    {
        return 3600;
    }
}
<?php

declare(strict_types=1);

namespace ReturnGuard\ScheduledTask;

use Psr\Log\LoggerInterface;
use ReturnGuard\Service\ReturnGuardScoringRunner;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: ReturnGuardScoringTask::class)]
class ReturnGuardScoringTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
        private readonly ReturnGuardScoringRunner $scoringRunner
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        $this->scoringRunner->run();
    }
}
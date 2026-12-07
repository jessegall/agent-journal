<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ContinueMarkingNotificationsRead;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Notifications\NotificationReceiptService;
use Carbon\CarbonImmutable;

#[RunContext(CommandEntry::EngineCleanup, 'continue marking notifications read')]
final readonly class ContinueMarkingNotificationsReadHandler implements CommandHandler
{
    public function __construct(private NotificationReceiptService $receipts) {}

    public function handle(ContinueMarkingNotificationsReadCommand $command): bool
    {
        return $this->receipts->continueMarkAll($command->scopeId, CarbonImmutable::now());
    }
}

<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordNarration;

use App\Agents\Activity\Contracts\ActivityLog;
use App\Agents\Enums\ActivityType;
use App\Bus\Contracts\CommandHandler;

final readonly class RecordNarrationHandler implements CommandHandler
{
    public function __construct(private ActivityLog $activity) {}

    public function handle(RecordNarrationCommand $command): void
    {
        $this->activity->record($command->dispatchedBy(), ActivityType::Narrated, $command->text);
    }
}

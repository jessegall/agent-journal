<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordNarration;

use App\Agents\Commands\RecordActivity\RecordActivityCommand;
use App\Agents\Enums\ActivityType;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use Generator;

/**
 * Writes the agent's narration into its activity.
 */
#[Atomic]
final readonly class RecordNarrationHandler implements CommandHandler
{
    /**
     * @return Generator<int, RecordActivityCommand, mixed, void>
     */
    public function handle(RecordNarrationCommand $command): Generator
    {
        yield new RecordActivityCommand($command->actor(), ActivityType::Narrated, $command->text);
    }
}

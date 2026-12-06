<?php

declare(strict_types=1);

namespace App\Agents\Commands\SaveFrameTimes;

use App\Agents\Dtos\FrameSettlement;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Moves the timing checkpoints of a batch of settled frames, after their effects committed.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class SaveFrameTimesCommand extends Command
{
    /**
     * The maintenance capability under which the engine settles the times of many frames at once.
     */
    public const string CLEANUP_SCOPE = 'engine.timing';

    /**
     * @param  list<FrameSettlement>  $settlements
     */
    public function __construct(public array $settlements) {}
}

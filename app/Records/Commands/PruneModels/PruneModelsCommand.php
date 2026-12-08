<?php

declare(strict_types=1);

namespace App\Records\Commands\PruneModels;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Records\RecordCommand;

/**
 * Prunes every model that is pruned: each deletes the records its prunable() query names. Only the scheduler runs it,
 * every minute.
 *
 * @extends RecordCommand<null>
 */
#[HandledBy(PruneModelsHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'model prune')]
final readonly class PruneModelsCommand extends RecordCommand {}

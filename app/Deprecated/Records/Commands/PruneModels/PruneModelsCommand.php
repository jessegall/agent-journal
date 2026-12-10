<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\PruneModels;

use App\Deprecated\Records\RecordCommand;

/**
 * Prunes every model that is pruned: each deletes the records its prunable() query names. Only the scheduler runs it,
 * every minute.
 *
 * @extends RecordCommand<null>
 *
 * @deprecated
 */
final readonly class PruneModelsCommand extends RecordCommand
{
}

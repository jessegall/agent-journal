<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Bus\Attributes\HandledBy;
use Domain\Memory\MemoryCommand;

/**
 * Lowers each of the calling agent's memories by one after a compaction, removing those that weigh nothing; only the
 * memory state runs it, once per compaction.
 *
 * @extends MemoryCommand<null>
 */
#[HandledBy(FadeMemoriesHandler::class)]
final readonly class FadeMemoriesCommand extends MemoryCommand {}

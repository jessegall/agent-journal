<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Bus\Command;

/**
 * Lowers each of the calling agent's memories by one after a compaction, removing those that weigh nothing; only the
 * memory state runs it, once per compaction.
 *
 * @extends Command<null>
 */
final readonly class FadeMemoriesCommand extends Command {}

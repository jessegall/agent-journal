<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\LimitNote;

use App\Deprecated\Bus\Command;

/**
 * A note of at most five characters, with an optional label of at most five.
 *
 * @extends Command<int>
 */
final readonly class LimitNoteCommand extends Command
{
    public function __construct(
        public string $text,
        public string|null $label = null,
    ) {}
}

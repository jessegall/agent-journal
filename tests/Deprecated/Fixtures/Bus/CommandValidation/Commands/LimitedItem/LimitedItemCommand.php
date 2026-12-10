<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\LimitedItem;

use App\Deprecated\Bus\Command;

/**
 * A command whose text, number and list each carry a limit.
 *
 * @extends Command<mixed>
 */
final readonly class LimitedItemCommand extends Command
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $label,
        public int $count,
        public array $tags,
        public string $note = '',
    ) {}
}

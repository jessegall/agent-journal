<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\CountUnregistered;

use App\Deprecated\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Enums\ItemSize;

/**
 * @extends Command<int>
 */
final readonly class CountUnregisteredCommand extends Command
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public int $itemId,
        public ItemSize $size,
        public array $tags,
        public string|null $note = null,
    ) {}
}

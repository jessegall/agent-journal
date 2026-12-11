<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\EnumLimitedItem;

use App\Deprecated\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Enums\ItemSize;

/**
 * A command with a limit on an enum, whose cases already limit it.
 *
 * @extends Command<mixed>
 */
final readonly class EnumLimitedItemCommand extends Command
{
    public function __construct(
        public ItemSize $size,
    ) {}
}

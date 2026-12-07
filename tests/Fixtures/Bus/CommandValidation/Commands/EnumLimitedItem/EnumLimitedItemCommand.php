<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\EnumLimitedItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\Max;
use Tests\Fixtures\Bus\CommandValidation\Enums\ItemSize;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command with a limit on an enum, whose cases already limit it.
 *
 * @extends Command<mixed>
 */
#[HandledBy(EnumLimitedItemHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final readonly class EnumLimitedItemCommand extends Command
{
    public function __construct(
        #[Max(5)]
        public ItemSize $size,
    ) {}
}

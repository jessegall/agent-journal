<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\EnumLimitedItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Enums\ItemSize;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command with a limit on an enum, whose cases already limit it.
 *
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class EnumLimitedItemCommand extends Command
{
    public function __construct(
        public ItemSize $size,
    ) {}
}

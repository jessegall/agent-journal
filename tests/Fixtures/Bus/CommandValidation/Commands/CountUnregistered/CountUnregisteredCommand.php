<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\CountUnregistered;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Enums\ItemSize;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * @extends Command<int>
 */
#[HandledBy(CountUnregisteredHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Create)]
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

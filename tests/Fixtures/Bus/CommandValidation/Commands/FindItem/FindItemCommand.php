<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\FindItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command with a rule that reads the database.
 *
 * @extends Command<mixed>
 */
#[HandledBy(FindItemHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Read)]
final readonly class FindItemCommand extends Command
{
    public function __construct(
        #[Exists('items', 'id')]
        public int $itemId,
    ) {}
}

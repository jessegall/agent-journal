<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\BrokenFindItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command with a rule that reads the database and whose constructor throws when built, since it names no table:
 * its refusal shows the rule was refused by name before it was ever built.
 *
 * @extends Command<mixed>
 */
#[HandledBy(BrokenFindItemHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Read)]
final readonly class BrokenFindItemCommand extends Command
{
    public function __construct(
        #[Exists]
        public int $itemId,
    ) {}
}

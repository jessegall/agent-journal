<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * Deals two cards, a deal fact after each draw, and fails after the second when asked to; it returns the cards.
 *
 * @extends Command<list<string>>
 */
#[HandledBy(RunCommandPairHandler::class)]
#[Authorize(DispatchFixturePolicy::class, AccessType::Edit)]
final readonly class RunCommandPairCommand extends Command
{
    public function __construct(public string $deck, public bool $fails = false) {}
}

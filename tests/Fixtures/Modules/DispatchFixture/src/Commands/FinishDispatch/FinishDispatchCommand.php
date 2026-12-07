<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * Draws a card as the terminal of a generator that yields nothing.
 *
 * @extends Command<string>
 */
#[HandledBy(FinishDispatchHandler::class)]
#[Authorize(DispatchFixturePolicy::class, AccessType::Edit)]
final readonly class FinishDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}

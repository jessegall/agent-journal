<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * Draws a card by returning the draw as its answer.
 *
 * @extends Command<string>
 */
#[HandledBy(ReturnDispatchResultHandler::class)]
#[Authorize(DispatchFixturePolicy::class, AccessType::Edit)]
final readonly class ReturnDispatchResultCommand extends Command
{
    public function __construct(public string $deck) {}
}

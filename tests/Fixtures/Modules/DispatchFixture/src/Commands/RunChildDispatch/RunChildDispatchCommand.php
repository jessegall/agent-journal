<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * Draws a card by yielding the draw and returning its reply.
 *
 * @extends Command<string>
 */
#[HandledBy(RunChildDispatchHandler::class)]
#[Authorize(DispatchFixturePolicy::class, AccessType::Edit)]
final readonly class RunChildDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}

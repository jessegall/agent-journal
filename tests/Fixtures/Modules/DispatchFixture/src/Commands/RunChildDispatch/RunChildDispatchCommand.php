<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * Draws a card by yielding the draw and returning its reply.
 *
 * @extends Command<string>
 */
#[Authorize(DispatchFixturePolicy::class, AccessType::Update)]
final readonly class RunChildDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}

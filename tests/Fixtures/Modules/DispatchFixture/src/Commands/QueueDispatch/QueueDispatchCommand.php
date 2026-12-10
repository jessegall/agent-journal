<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * Answers its acknowledgement at once and draws a card when the attempt finishes.
 *
 * @extends Command<string>
 */
#[Authorize(DispatchFixturePolicy::class, AccessType::Update)]
final readonly class QueueDispatchCommand extends Command
{
    public function __construct(public string $deck, public string $acknowledgement) {}
}

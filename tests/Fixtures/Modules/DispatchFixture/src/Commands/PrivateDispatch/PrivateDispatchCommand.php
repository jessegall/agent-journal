<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * @extends Command<string>
 */
#[HandledBy(PrivateDispatchHandler::class)]
#[Authorize(DispatchFixturePolicy::class, AccessType::Edit)]
final readonly class PrivateDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}

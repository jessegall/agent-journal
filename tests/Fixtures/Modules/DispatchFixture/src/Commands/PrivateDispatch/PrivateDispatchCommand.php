<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * @extends Command<string>
 */
#[Authorize(DispatchFixturePolicy::class, AccessType::Update)]
final readonly class PrivateDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * @extends Command<string>
 */
#[HandledBy(ReadDispatchResultFactory::class)]
#[Authorize(DispatchFixturePolicy::class, AccessType::Edit)]
final readonly class ReadDispatchResultCommand extends Command
{
    public function __construct(public string $deck) {}
}

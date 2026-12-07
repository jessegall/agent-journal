<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\SingletonItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * @extends Command<mixed>
 */
#[HandledBy(SingletonItemHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final readonly class SingletonItemCommand extends Command
{
    public function __construct() {}
}

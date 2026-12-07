<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\ArrayResultItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * @extends Command<mixed>
 */
#[HandledBy(ArrayResultItemHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final readonly class ArrayResultItemCommand extends Command
{
    public function __construct() {}
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Garden\Commands\Water;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final readonly class IrrigateCommand extends Command
{
    public function __construct() {}
}

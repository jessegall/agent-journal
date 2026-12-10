<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Layouts\Commands\ValidateLayout;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command of the layout fixture: a pair in the final Commands layout.
 *
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class ValidateLayoutCommand extends Command
{
    public function __construct() {}
}

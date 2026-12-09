<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Layouts\Commands\ValidateLayout;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command of the layout fixture: a pair in the final Commands layout.
 *
 * @extends Command<mixed>
 */
#[HandledBy(ValidateLayoutHandler::class)]
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final readonly class ValidateLayoutCommand extends Command
{
    public function __construct() {}
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\MiddlewareRegistration\Commands\RegisterMiddleware;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * @extends Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class RegisterMiddlewareCommand extends Command
{
    public function __construct() {}
}

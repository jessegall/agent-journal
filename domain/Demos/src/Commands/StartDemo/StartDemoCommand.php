<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\StartDemo;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Enums\DemoStartCause;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Starts a new run of a demo, when the one who asks may start it from where it stands.
 *
 * @extends Command<DemoResource>
 */
#[Policy(Demo::class, Authorize::Update)]
final readonly class StartDemoCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoStartCause $cause = DemoStartCause::Manager,
    ) {}
}

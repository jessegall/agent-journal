<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\StopDemo;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Stops a demo.
 *
 * @extends Command<DemoResource>
 */
#[Policy(Demo::class, Authorize::Update)]
final readonly class StopDemoCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoStopReason $reason = DemoStopReason::ByHand,
    ) {}
}

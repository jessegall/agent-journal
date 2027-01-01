<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\SettleDemo;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Does what a passed deadline of a demo asks.
 *
 * @extends Command<DemoResource>
 */
final readonly class SettleDemoCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
    ) {}
}

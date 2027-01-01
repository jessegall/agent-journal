<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\DeleteDemo;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Deletes a demo and what it left behind.
 *
 * @extends Command<DemoResource>
 */
#[Policy(Demo::class, Authorize::Delete)]
final readonly class DeleteDemoCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\KeepDemoContainers;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Data\DemoContainersData;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Keeps the ids of the containers made for a run.
 *
 * @extends Command<DemoResource>
 */
final readonly class KeepDemoContainersCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoContainersData $data,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\ForgetDemoContainers;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Notes that the containers of a run are removed.
 *
 * @extends Command<DemoResource>
 */
final readonly class ForgetDemoContainersCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoRunData $data,
    ) {}
}

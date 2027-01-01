<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\CheckDemoRun;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Notes that the app of a run is being checked.
 *
 * @extends Command<DemoResource>
 */
final readonly class CheckDemoRunCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoRunData $data,
    ) {}
}

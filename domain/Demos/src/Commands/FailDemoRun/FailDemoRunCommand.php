<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\FailDemoRun;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Data\DemoFailureData;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Notes why a run could not go on.
 *
 * @extends Command<DemoResource>
 */
final readonly class FailDemoRunCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoFailureData $data,
    ) {}
}

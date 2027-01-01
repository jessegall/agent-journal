<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\NoteDemoUse;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;

/**
 * Keeps a run of a demo awake.
 *
 * @extends Command<DemoResource>
 */
final readonly class NoteDemoUseCommand extends Command
{
    public function __construct(
        #[Target(Demo::class)]
        public string $demoId,
        public DemoRunData $data,
    ) {}
}

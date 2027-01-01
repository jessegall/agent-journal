<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\KeepDemoContainers;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(KeepDemoContainersCommand::class)]
final readonly class KeepDemoContainersHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Keeps them.
     */
    public function handle(KeepDemoContainersCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->keepContainers($command->data);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

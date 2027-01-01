<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\StopDemo;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(StopDemoCommand::class)]
final readonly class StopDemoHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Stops it.
     */
    public function handle(StopDemoCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->stop($command->reason);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

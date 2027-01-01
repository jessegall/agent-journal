<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\CheckDemoRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(CheckDemoRunCommand::class)]
final readonly class CheckDemoRunHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Notes it.
     */
    public function handle(CheckDemoRunCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->check($command->data);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

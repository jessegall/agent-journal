<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\ReadyDemoRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(ReadyDemoRunCommand::class)]
final readonly class ReadyDemoRunHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Notes it.
     */
    public function handle(ReadyDemoRunCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->ready($command->data);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

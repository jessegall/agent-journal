<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\ForgetDemoContainers;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(ForgetDemoContainersCommand::class)]
final readonly class ForgetDemoContainersHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Notes it.
     */
    public function handle(ForgetDemoContainersCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->forgetContainers($command->data);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

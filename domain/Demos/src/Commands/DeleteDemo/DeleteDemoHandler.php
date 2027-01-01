<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\DeleteDemo;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(DeleteDemoCommand::class)]
final readonly class DeleteDemoHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Deletes it.
     */
    public function handle(DeleteDemoCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->retire();

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\CreateDemo;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Enums\DemoStartCause;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoAccess;
use Domain\Demos\Support\DemoFollowUp;
use Domain\Demos\Support\DemoRoom;
use Generator;
use Domain\Projects\Models\Project;

#[Handles(CreateDemoCommand::class)]
final readonly class CreateDemoHandler extends CommandHandler
{
    public function __construct(
        private DemoFollowUp $followUp,
        private DemoRoom $room,
        private DemoAccess $access,
    ) {}

    /**
     * Makes or finds the demo and starts it when there is room; a demo stopped by hand stays stopped.
     */
    public function handle(CreateDemoCommand $command, Project $project, Actor $actor): Generator
    {
        $demo = Demo::create($actor, $project->id, $command->data, $command->sourceBytes, $this->access);

        $before = $demo->asResource();

        if ($demo->isStartableBy(DemoStartCause::Visit)) {
            $hasRoom = yield from $this->room->makeFor($before);

            if ($hasRoom) {
                $demo->start(DemoStartCause::Visit);
            }
        }

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

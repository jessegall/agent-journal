<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\StartDemo;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Domain\Demos\Support\DemoRoom;
use Domain\Projects\Contracts\ProjectsApi;
use Generator;

#[Handles(StartDemoCommand::class)]
final readonly class StartDemoHandler extends CommandHandler
{
    public function __construct(
        private DemoFollowUp $followUp,
        private DemoRoom $room,
        private ProjectsApi $projects,
    ) {}

    /**
     * Starts the run.
     */
    public function handle(StartDemoCommand $command, Demo $demo): Generator
    {
        $isDockerAllowed = $this->projects->findById($demo->project_id)
            ->filter(static fn ($project): bool => $project->isDockerAllowed)
            ->isDefined();

        throw_unless($isDockerAllowed, DemoRefused::dockerDisabled());

        $before = $demo->asResource();

        // A start that does nothing stops no other demo.
        if ($demo->isStartableBy($command->cause)) {
            $hasRoom = yield from $this->room->makeFor($before);

            throw_unless($hasRoom, DemoRefused::noRoom());
        }

        $demo->start($command->cause);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}

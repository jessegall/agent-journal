<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChangeProjectTests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ChangeProjectTestsData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\TestsChooser;

/**
 * Saves where the signed-in owner of the project lets its tests run.
 */
#[Handles(ChangeProjectTestsCommand::class)]
final readonly class ChangeProjectTestsHandler extends CommandHandler
{
    public function __construct(private TestsChooser $chooser) {}

    /**
     * The project with its new choice, refused to anyone but its owner signed in.
     */
    public function handle(Project $project, ChangeProjectTestsData $data, Actor $actor): Project
    {
        if (! $this->chooser->mayChoose($actor, $project)) {
            throw ProjectRefused::testsOwnerOnly();
        }

        $project->changeTestsRunOn($data);

        return $project;
    }
}

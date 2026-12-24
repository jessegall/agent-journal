<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Support;

use App\Engine\Options\Option;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notes\Resources\NoteResource;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\ProjectResource;

/**
 * Seeds projects, notes in them, and the project an agent works in.
 */
trait SeedsNotes
{
    /**
     * A new project of the acting actor.
     */
    private function project(string $name = 'Webshop'): ProjectResource
    {
        return $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)));
    }

    /**
     * A new note of the project by the acting actor.
     */
    private function note(string $projectId, string $title = 'Test server', string $text = '203.0.113.7'): NoteResource
    {
        return $this->dispatch(new CreateNoteCommand(CreateNoteData::new($title, $text, $projectId)));
    }

    /**
     * Lets every agent work in the project, or in none.
     *
     * @param  Option<string>  $projectId
     */
    private function workIn(Option $projectId): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn($projectId);

        $this->app->instance(WorkingProjectReader::class, $working);
    }
}

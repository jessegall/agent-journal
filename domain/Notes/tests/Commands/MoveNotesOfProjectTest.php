<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notes\Commands\MoveNotesOfProject\MoveNotesOfProjectCommand;
use Domain\Notes\Exceptions\NoteRefused;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveNotesOfProjectCommand::class)]
final class MoveNotesOfProjectTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotes;

    public function test_a_project_with_notes_is_deleted_by_a_user_that_says_where_they_go(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $project = $this->project();
        $other = $this->project('Stock');
        $note = $this->note($project->id);

        Bus::fake([RemoveProjectLeftover::class]);

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->deleteProject($project->id, $other->id)),
            NoteRefused::class,
        );

        $this->assertThrows(fn () => $this->deleteProject($project->id), NoteRefused::class);

        $this->deleteProject($project->id, $other->id);

        $this->assertSame($other->id, $this->projectOf($note->id)->get());
        $this->assertSame($user->actorId(), Note::query()->findOrFail($note->id)->actor_id);

        $this->deleteProject($other->id, ProjectRecords::NO_PROJECT);

        $this->assertTrue($this->projectOf($note->id)->isEmpty());
    }

    /**
     * Deletes the project, with where its notes go when that is given.
     *
     * @param  string  $projectId
     * @param  string|Option<string>  $destination
     * @return void
     */
    private function deleteProject(string $projectId, string|Option $destination = new None()): void
    {
        $this->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::new(destination: $destination)));
    }

    /**
     * The id of the project the note is kept with now.
     *
     * @param  string  $noteId
     * @return Option<string>
     */
    private function projectOf(string $noteId): Option
    {
        return Note::query()->findOrFail($noteId)->asResource()->projectId;
    }
}

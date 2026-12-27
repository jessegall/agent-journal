<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Listeners;

use Domain\Notes\Listeners\JoinNotesOfLinkedProject;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\Models\Project;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[ListenerTest(JoinNotesOfLinkedProject::class)]
final class JoinNotesOfLinkedProjectTest extends EngineTestCase
{
    use SeedsNotes;

    #[WritesRecords('a joined project, which would bring its own event before the test does')]
    public function test_the_notes_of_a_project_follow_it_into_the_one_that_holds_its_folder(): void
    {
        $this->actor();

        $joined = $this->project();
        $holding = $this->project('Stock');
        $note = $this->note($joined->id);
        $linked = new ProjectFolderLinked($joined->id, $joined->number);
        $listener = $this->app->make(JoinNotesOfLinkedProject::class);

        $listener->handle($linked);

        $this->assertSame($joined->id, Note::query()->findOrFail($note->id)->project_id->get());

        Project::query()->whereKey($joined->id)->update(['joined_project_id' => $holding->id]);

        $listener->handle($linked);

        $this->assertSame($holding->id, Note::query()->findOrFail($note->id)->project_id->get());
    }
}

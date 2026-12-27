<?php

declare(strict_types=1);

namespace Tests\Tags;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Tags\Tests\Support\SeedsTags;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Creates records from different domains when their integration with tags is the subject of the test.
 */
trait SeedsTagExamples
{
    use SeedsTags;

    /**
     * The reference to a new task.
     */
    private function task(string $title = 'Count the parts'): string
    {
        $data = CreateTaskData::new(title: $title, brief: 'Do it.');
        $task = $this->dispatch(new CreateTaskCommand($data));

        return "task:{$task->id}";
    }

    /**
     * The reference to a new published document.
     */
    private function document(string $title = 'Stock list'): string
    {
        $data = CreateDocumentData::new(title: $title, body: 'One line per part.');
        $document = $this->dispatch(new CreateDocumentCommand($data));

        return "document:{$document->id}";
    }

    /**
     * Takes a tagged document out of public lists by making it a draft again.
     */
    #[WritesRecords('A document that is a draft again, which no command makes of a published one.')]
    private function hide(string $document): void
    {
        DB::table('documents')
            ->where('id', Str::after($document, ':'))
            ->update(['drafter_id' => $this->app->make(CurrentActor::class)->actor()->actorId()]);
    }

    /**
     * The reference to a new note outside every project.
     */
    private function note(string $title = 'Part numbers'): string
    {
        $data = CreateNoteData::new($title, 'They start at 100.', 'none');
        $note = $this->dispatch(new CreateNoteCommand($data));

        return "note:{$note->id}";
    }
}

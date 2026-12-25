<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Resources\TagResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Seeds records of three sorts, and tags on them.
 */
trait SeedsTags
{
    /**
     * A new task, written type:id.
     */
    private function task(string $title = 'Count the parts'): string
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it.')));

        return "task:{$task->id}";
    }

    /**
     * A new published document, written type:id.
     */
    private function document(string $title = 'Stock list'): string
    {
        $data = CreateDocumentData::new(title: $title, body: 'One line per part.');

        return "document:{$this->dispatch(new CreateDocumentCommand($data))->id}";
    }

    /**
     * Makes the document a draft again, so nobody finds it by a tag.
     */
    #[WritesRecords('A document that is a draft again, which no command makes of a published one.')]
    private function hide(string $document): void
    {
        DB::table('documents')
            ->where('id', Str::after($document, ':'))
            ->update(['drafter_id' => $this->app->make(CurrentActor::class)->actor()->actorId()]);
    }

    /**
     * A new note outside every project, written type:id.
     */
    private function note(string $title = 'Part numbers'): string
    {
        $note = $this->dispatch(new CreateNoteCommand(CreateNoteData::new($title, 'They start at 100.', 'none')));

        return "note:{$note->id}";
    }

    /**
     * Puts the tag of the name on the records.
     */
    private function tag(string $name, string ...$records): TagResource
    {
        $this->dispatch(new TagRecordsCommand(TagRecordsData::new(array_values($records), [$name], isNew: true)));

        return Tag::query()->named($name)->sole()->asResource();
    }

    /**
     * The ids of the tags of the record, the one it got first in front.
     *
     * @param  string  $record
     * @return list<string>
     */
    private function tagIdsOf(string $record): array
    {
        [$type, $id] = explode(':', $record);

        return Tag::query()->forRecord(new RecordReference($type, $id))->pluck('tags.id')->all();
    }

    /**
     * The names of the tags the viewer finds, the most used first.
     *
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function namesFor(Actor $viewer): array
    {
        return Tag::query()->mostUsedFirst($viewer)->pluck('name')->all();
    }
}

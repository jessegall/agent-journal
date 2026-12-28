<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DockRestriction::class)]
final class QuestionDockRestrictionTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    public function test_the_dock_reads_only_the_chats_where_a_question_is_marked(): void
    {
        Queue::fake([DockRecordWhenReady::class]);

        $inbox = $this->openInbox('Questions', [$this->actor()]);
        $data = CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.');
        $question = $this->dispatch(new CreateQuestionCommand($data));
        $record = RecordReference::to(Question::class, $question->id);
        $dockable = new ImmediateDockable($record);
        $this->dispatch(new MarkAndDockRecordCommand($inbox->id, $dockable));

        $item = CreateDockItemData::new($record->toText());
        $command = new CreateDockItemCommand($inbox->id, $item);
        $queries = $this->queriesOn('chat_marks', fn () => $this->dispatch($command));
        $locations = array_filter($queries, str_starts_with(?, 'select "inbox_id" from "chat_marks"'));

        $this->assertCount(1, $locations, implode("\n", $queries));
        $this->assertSame(1, DockItem::query()->openIn($inbox->id)->count());
    }
}

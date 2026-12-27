<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockRecordCommand::class)]
final class OfferRecordOfDomainsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_question_gets_its_mark_once_and_its_card(): void
    {
        $chatId = $this->dockChat();
        $data = CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.');
        $question = $this->dispatch(new CreateQuestionCommand($data));
        $record = RecordReference::to(Question::class, $question->id);

        $this->dispatch(new DockRecordCommand($chatId, $record));
        $this->dispatch(new DockRecordCommand($chatId, $record));

        $this->assertSame(1, ChatMark::query()->inInbox($chatId)->forRecord($record)->count());
        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Models\Question;

#[CommandTest(ShowRecordCommand::class)]
final class ShowRecordTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_the_record_gets_its_mark_and_then_its_card_in_the_chat(): void
    {
        $actor = $this->actor();
        $question = $this->question();
        $chat = $this->chatOf($actor);
        $record = RecordReference::to(Question::class, $question->id);

        $this->dispatch(new ShowRecordCommand($chat->id, new ImmediateDockable($record, isWaiting: true)));

        $this->assertSame(1, ChatMark::query()->forRecord($record)->count());
        $this->assertTrue(DockItem::query()->openIn($chat->id)->option()->isDefined());
    }
}

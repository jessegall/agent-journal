<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\CloseAnsweredQuestion;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\QuestionsApi;

#[ListenerTest(CloseAnsweredQuestion::class)]
final class CloseAnsweredQuestionTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_an_answered_question_leaves_the_dock_and_its_answer_is_written_once(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->domain(QuestionsApi::class)->answer($question->id, AnswerQuestionData::from(['answer' => 'Postgres']));

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
        $this->assertDatabaseCount('messages', 1);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\CloseCancelledQuestion;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\QuestionsApi;

#[ListenerTest(CloseCancelledQuestion::class)]
final class CloseCancelledQuestionTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_a_reworded_question_stays_and_a_cancelled_one_leaves(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->domain(QuestionsApi::class)->update($question->id, UpdateQuestionData::from(['title' => 'Which store?']));

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());

        $this->domain(QuestionsApi::class)->update($question->id, UpdateQuestionData::from(['status' => QuestionStatus::Revoked]));

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
    }
}

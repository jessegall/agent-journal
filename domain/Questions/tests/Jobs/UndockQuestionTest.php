<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Jobs;

use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Jobs\UndockQuestion;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndockQuestion::class)]
final class UndockQuestionTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsChatQuestions;

    public function test_a_reworded_question_stays_and_a_cancelled_one_leaves(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::new(title: 'Which store?')));

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());

        $this->dispatch(
            new UpdateQuestionCommand($question->id, UpdateQuestionData::new(status: QuestionStatus::Withdrawn)),
        );

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
    }

    public function test_an_answered_question_leaves_the_dock_and_its_answer_is_written_once(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: 'Postgres')));

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
        $this->assertCount(1, $this->messagesIn($chat->id));
    }

    public function test_a_deleted_question_leaves_the_dock(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->dispatch(new DeleteQuestionCommand($question->id));

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\AnswerChatQuestion\AnswerChatQuestionCommand;
use Domain\Chat\Exceptions\ChatQuestionRefused;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\QuestionsApi;

#[Tests(AnswerChatQuestionCommand::class)]
final class AnswerChatQuestionTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_the_question_of_the_chat_is_answered(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $this->dispatch(new AnswerChatQuestionCommand($chat->id, $question->id, AnswerQuestionData::from(['answer' => 'Postgres'])));

        $answered = $this->domain(QuestionsApi::class)->findOrFail($question->id);
        $this->assertSame([QuestionStatus::Answered, 'Postgres'], [$answered->status, $answered->answer->get()]);
    }

    public function test_a_question_of_another_chat_is_refused(): void
    {
        $actor = $this->actor();
        $this->chatOf($actor);
        $question = $this->question();
        $other = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Other']), [$actor]);

        $this->assertThrows(
            fn () => $this->dispatch(new AnswerChatQuestionCommand($other->id, $question->id, AnswerQuestionData::from(['answer' => 'Postgres']))),
            ChatQuestionRefused::class,
        );
    }
}

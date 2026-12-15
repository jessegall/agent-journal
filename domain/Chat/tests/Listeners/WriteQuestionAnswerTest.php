<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\WriteQuestionAnswer;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\QuestionsApi;

#[ListenerTest(WriteQuestionAnswer::class)]
final class WriteQuestionAnswerTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_an_answer_given_anywhere_is_written_once_in_the_chat_of_the_question(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();

        $this->domain(QuestionsApi::class)->answer($question->id, AnswerQuestionData::from(['answer' => 'Postgres']));

        $body = WriteQuestionAnswer::messageOf(new QuestionAnswered($question->id, $question->number, 'Postgres'));

        $this->assertDatabaseCount('messages', 1);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $chat->id,
            'actor_id' => $actor->getKey(),
            'body' => $body,
        ]);
    }

    public function test_the_listener_run_twice_leaves_one_message(): void
    {
        $actor = $this->actor();

        $this->chatOf($actor);

        $question = $this->question();

        $this->domain(QuestionsApi::class)->answer($question->id, AnswerQuestionData::from(['answer' => 'Postgres']));

        $this->app->make(WriteQuestionAnswer::class)->handle(new QuestionAnswered($question->id, $question->number, 'Postgres'));

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_the_answer_of_an_actor_outside_the_chat_still_reaches_the_agent(): void
    {
        $this->chatOf($this->actor());

        $question = $this->question();
        $outsider = $this->newActor();

        $this->asActor($outsider, fn () => $this->domain(QuestionsApi::class)->answer($question->id, AnswerQuestionData::from(['answer' => 'Postgres'])));

        $body = __('chat.listeners.write_question_answer.answer_of', [
            'name' => $outsider->name(),
            'number' => $question->number,
            'answer' => 'Postgres',
        ]);

        $this->assertDatabaseHas('messages', ['body' => $body]);
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'answer' => 'Postgres']);
    }

    public function test_the_answer_to_a_question_of_no_chat_is_written_nowhere(): void
    {
        $this->actor();

        $question = $this->question();

        $this->domain(QuestionsApi::class)->answer($question->id, AnswerQuestionData::from(['answer' => 'Postgres']));

        $this->assertDatabaseCount('messages', 0);
    }
}

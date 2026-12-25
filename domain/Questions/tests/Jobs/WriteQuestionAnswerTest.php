<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Jobs\WriteQuestionAnswer;
use Domain\Questions\Models\Question;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(WriteQuestionAnswer::class)]
final class WriteQuestionAnswerTest extends EngineTestCase
{
    use SeedsChatQuestions;
    use SeedsInbox;

    public function test_an_answer_given_anywhere_is_written_once_in_the_chat_of_the_question(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();

        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: 'Postgres')));

        $body = WriteQuestionAnswer::messageOf($question->number, 'Postgres');

        $messages = $this->messagesIn($chat->id);

        $this->assertCount(1, $messages);
        $this->assertSame($actor->actorId(), $messages[0]->actorId);
        $this->assertSame($body, $messages[0]->body);
    }

    public function test_an_answer_of_several_choices_starts_on_a_line_of_its_own(): void
    {
        $this->assertStringEndsWith(
            ": \n\n- Dutch\n- English",
            WriteQuestionAnswer::messageOf(3, "- Dutch\n- English"),
        );
    }

    public function test_the_job_run_twice_leaves_one_message(): void
    {
        $actor = $this->actor();

        $chat = $this->chatOf($actor);

        $question = $this->question();

        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: 'Postgres')));

        $again = new WriteQuestionAnswer($question->id, $question->number, 'Postgres', new Some($chat->id));

        $this->app->call([$again, 'handle']);

        $this->assertCount(1, $this->messagesIn($chat->id));
    }

    public function test_the_answer_of_an_actor_outside_the_chat_still_reaches_the_agent(): void
    {
        $chat = $this->chatOf($this->actor());

        $question = $this->question();
        $outsider = $this->newActor();

        $this->asActor(
            $outsider,
            fn () => $this->dispatch(
                new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: 'Postgres')),
            ),
        );

        $body = __('questions.prompts.answer_of', [
            'name' => $outsider->name(),
            'number' => $question->number,
            'answer' => 'Postgres',
        ]);

        $messages = $this->messagesIn($chat->id);

        $this->assertCount(1, $messages);
        $this->assertSame($body, $messages[0]->body);
        $this->assertSame('Postgres', Question::query()->findOrFail($question->id)->asResource()->answer->get());
    }

    public function test_the_answer_to_a_question_of_no_chat_is_written_nowhere(): void
    {
        $actor = $this->actor();
        $unrelated = $this->openInbox('Talk', [$actor]);

        $question = $this->question();

        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: 'Postgres')));

        $this->assertCount(0, $this->messagesIn($unrelated->id));
    }

    /**
     * The messages written in the chat.
     *
     * @param  string  $chatId
     * @return list<MessageContract>
     */
    private function messagesIn(string $chatId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chatId)->last(50))
            ->reverse()
            ->values()
            ->all();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Jobs;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Jobs\WriteQuestionAnswer;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteQuestionAnswer::class)]
final class WriteQuestionAnswerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsChatQuestions;
    use SeedsInbox;

    public function test_an_answer_of_several_choices_starts_on_a_line_of_its_own(): void
    {
        $this->assertStringEndsWith(
            ": \n\n- Dutch\n- English",
            WriteQuestionAnswer::messageOf(3, "- Dutch\n- English"),
        );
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

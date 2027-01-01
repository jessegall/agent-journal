<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Events\RecordReplyUnwritten;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Jobs\WriteQuestionAnswer;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteQuestionAnswer::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AnswersInChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsChatQuestions;
    use SeedsInbox;

    /**
     * Whether each message written was written for a user.
     *
     * @var list<bool>
     */
    private array $standIns = [];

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

        Event::listen(MessageCreated::class, $this->noteStandIn(...));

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

        $this->assertSame([true], $this->standIns);

        $this->assertCount(1, $messages);
        $this->assertSame($body, $messages[0]->body);
        $this->assertSame('Postgres', Question::query()->findOrFail($question->id)->asResource()->answer->get());
    }

    public function test_the_answer_reaches_the_agent_as_a_notice_while_chats_are_switched_off(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$user, $agent]);

        $this->workInRun($agent, $chat->id);

        $question = $this->asActor($agent, fn (): QuestionResource => $this->question());

        $this->dispatch(new UpdateDomainSwitchCommand('chat', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();
        $this->recordEvents();

        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new(answer: 'Postgres')));

        $this->assertRaised(
            RecordReplyUnwritten::class,
            static fn (RecordReplyUnwritten $notice): bool => $notice->actorId === $question->actorId
                && str_contains($notice->line, 'Postgres'),
        );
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

    /**
     * Notes whether a message was written in the name of a user who did not write it.
     */
    private function noteStandIn(MessageCreated $event): void
    {
        $this->standIns[] = $event->isStandIn;
    }
}

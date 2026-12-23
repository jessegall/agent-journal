<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Automation;

use App\Engine\Actors\JournalActor;
use App\Engine\Bus\Data\CauseData;
use App\Engine\Options\None;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\Listeners\ShowAutomationRun;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\AutomatesChats;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\MessageCauseReader;
use Domain\Core\Inboxes\Support\MessageCreatedSource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(MessageCreatedSource::class)]
#[CoversClass(MessageCauseReader::class)]
#[CoversClass(ShowAutomationRun::class)]
final class SaidInChatTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_new_message_sets_it_off_and_an_edited_one_does_not(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);

        $message = $this->domain(InboxesApi::class)->send($chat->id, 'All is well');

        $this->dispatch(new UpdateMessageCommand($chat->id, $message->id, UpdateMessageData::new('We are blocked')));
        $this->assertSame(['We are blocked'], $this->bodiesIn($chat->id));

        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');
        $this->assertSame(['We are blocked', 'Blocked!', 'What is missing?'], $this->bodiesIn($chat->id));
    }

    public function test_the_words_in_another_chat_set_nothing_off(): void
    {
        $user = $this->actor();
        $chat = $this->inboxWith($user, $this->newActor());
        $other = $this->inboxWith($user, $this->newActor());

        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);
        $this->domain(InboxesApi::class)->send($other->id, 'Blocked!');

        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_delayed_creation_matches_the_original_words(): void
    {
        Bus::fake([StartSaidAutomations::class]);

        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);
        $inboxes = $this->domain(InboxesApi::class);
        $original = $inboxes->send($chat->id, 'Blocked!');
        $edited = $inboxes->send($chat->id, 'All is well');

        $this->dispatch(new UpdateMessageCommand($chat->id, $original->id, UpdateMessageData::new('All is well')));
        $this->dispatch(new UpdateMessageCommand($chat->id, $edited->id, UpdateMessageData::new('Blocked!')));

        foreach (Bus::dispatched(StartSaidAutomations::class) as $job) {
            $this->app->call([$job, 'handle']);
        }

        $this->assertSame("message:{$original->id}", AutomationRun::query()->sole()->occurrence);
    }

    public function test_an_automation_that_says_its_own_word_goes_off_once_and_has_one_line_about_it(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        $this->sayingOn(SaidTriggerData::word('blocked'), 'Who is blocked?', $chat->id);
        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');

        $this->assertSame(['Blocked!', 'Who is blocked?'], $this->bodiesIn($chat->id));
        $this->assertSame(['stopped' => 1, 'succeeded' => 1], $this->endings());
        $this->assertSame(2, ChatMark::query()->inInbox($chat->id)->count());
    }

    public function test_automations_that_set_each_other_off_stop_after_ten(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        for ($step = 1; $step <= CauseData::LIMIT + 1; $step++) {
            $next = $step + 1;

            $this->sayingOn(SaidTriggerData::word("step{$step}"), "step{$next}", $chat->id);
        }

        $this->domain(InboxesApi::class)->send($chat->id, 'step1');

        $this->assertCount(1 + CauseData::LIMIT, $this->bodiesIn($chat->id));
        $this->assertSame(['stopped' => 1, 'succeeded' => CauseData::LIMIT], $this->endings());
    }

    public function test_what_an_agent_answers_to_it_does_not_set_it_off_again_but_its_next_turn_does(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->inboxWith($user, $agent);

        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);
        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');

        $this->asActor($agent, function () use ($agent, $chat): void {
            $this->workInRun($agent, $chat->id);
            $this->readAll($chat->id);
            $this->domain(InboxesApi::class)->send($chat->id, 'Still blocked');
        });

        $this->assertSame(['Blocked!', 'What is missing?', 'Still blocked'], $this->bodiesIn($chat->id));
        $this->assertSame(['stopped' => 1, 'succeeded' => 1], $this->endings());

        $this->travel(1)->hours();

        $this->asActor($agent, function () use ($agent, $chat): void {
            $this->workInRun($agent, $chat->id);
            $this->domain(InboxesApi::class)->send($chat->id, 'Blocked by something new');
        });

        $this->assertSame(['stopped' => 1, 'succeeded' => 2], $this->endings());
    }

    public function test_what_a_script_answers_to_it_does_not_set_it_off_again(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $chat = $this->inboxWith($this->actor(), $this->agentActor());

        $source = implode("\n", [
            'USE Journal.Inboxes.Events',
            '',
            'GLOBAL SCOPE Journal.Actors.Scope.Agent',
            '',
            'ON MessageCreated AS event',
            '  REQUIRE event.authorId IS "'.JournalActor::ID.'"',
            '  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: "Still blocked")',
            'END',
            '',
        ]);

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Echo', source: $source)));
        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);
        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');

        $this->assertSame(['Blocked!', 'What is missing?', 'Still blocked'], $this->bodiesIn($chat->id));
        $this->assertSame(['stopped' => 1, 'succeeded' => 1], $this->endings());
    }

    /**
     * Has the acting actor read every message of the chat.
     */
    private function readAll(string $chatId): void
    {
        $versions = Inbox::query()->findOrFail($chatId)->messages()->pluck('version', 'id')->all();

        $this->dispatch(new ReadMessagesCommand([$chatId], $versions));
    }

    /**
     * The words of the messages in the chat, the oldest first.
     *
     * @return list<string>
     */
    private function bodiesIn(string $chatId): array
    {
        return Inbox::query()->findOrFail($chatId)->messages()->reorder('number')->pluck('body')->all();
    }

    /**
     * How many runs ended in each way.
     *
     * @return array<string, int>
     */
    private function endings(): array
    {
        return AutomationRun::query()
            ->get()
            ->countBy(static fn (AutomationRun $run): string => $run->status->value)
            ->sortKeys()
            ->all();
    }
}

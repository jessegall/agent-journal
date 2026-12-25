<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Actions;

use App\Engine\Actors\JournalActor;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Bus\LeftMessageSender;
use App\Engine\Options\None;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Listeners\ShowAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\MessageCreatedSource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\Support\EngineTestCase;

#[CoversClass(CauseReader::class)]
#[CoversClass(ShowAutomationRun::class)]
#[CoversClass(MessageCreatedSource::class)]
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

    public function test_a_failed_queue_handoff_recovers_the_run_without_sending_the_event_again(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);

        $received = 0;

        Event::listen(MessageCreated::class, static function () use (&$received): void {
            $received++;
        });

        $unavailable = true;

        Queue::before(static function (JobProcessing $event) use (&$unavailable): void {
            if ($unavailable && $event->job->resolveName() === StartSaidAutomations::class) {
                $unavailable = false;

                throw new RuntimeException('Queue handoff failed');
            }
        });

        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');

        $this->assertSame(['Blocked!'], $this->bodiesIn($chat->id));
        $this->assertSame(1, $received);
        $this->assertDatabaseCount('bus_outbox', 1);

        $this->travel(2)->minutes();

        $sendLeft = $this->app->make(LeftMessageSender::class);

        $this->app->call($sendLeft(...));
        $this->app->call($sendLeft(...));

        $this->assertSame(['Blocked!', 'What is missing?'], $this->bodiesIn($chat->id));
        $this->assertSame(2, $received);
        $this->assertSame(['succeeded' => 1], $this->endings());
        $this->assertDatabaseCount('bus_outbox', 0);
    }

    public function test_sending_checks_the_same_number_of_queries_with_ten_or_ten_thousand_rules(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $rule = $this->sayingOn(SaidTriggerData::word('blocked build'), 'What is missing?', $chat->id);
        $table = DB::table('automations');
        $template = (array) $table->where('id', $rule->id)->sole();

        $this->domain(InboxesApi::class)->send($chat->id, 'Ready');

        self::storeUnrelatedRules($template, 1, 9);

        $few = $this->queriesForBlockedMessage($chat->id);

        self::storeUnrelatedRules($template, 10, 9999);

        DB::statement('ANALYZE automations');

        $many = $this->queriesForBlockedMessage($chat->id);

        $this->assertDatabaseCount('automations', 10000);
        $this->assertSame(array_column($few, 'query'), array_column($many, 'query'));
        $this->assertDatabaseCount('automation_runs', 0);

        $candidates = array_values(array_filter($many, static fn (array $query): bool => str_contains(
            $query['query'],
            '"said_word" in',
        )));

        $this->assertCount(1, $candidates);

        $lookup = $candidates[0];
        $plan = DB::selectOne('EXPLAIN (FORMAT JSON) '.$lookup['query'], $lookup['bindings']);

        $this->assertStringContainsString('automations_waiting_for_words', $plan->{'QUERY PLAN'});
    }

    /**
     * Adds irrelevant words in batches so the query planner has a representative table.
     *
     * @param  array<string, mixed>  $template
     * @param  int  $first
     * @param  int  $last
     */
    private static function storeUnrelatedRules(array $template, int $first, int $last): void
    {
        foreach (array_chunk(range($first, $last), 250) as $numbers) {
            $rows = [];

            foreach ($numbers as $number) {
                $rows[] = array_replace($template, [
                    'id' => (string) Str::ulid(),
                    'number' => $template['number'] + $number,
                    'said_word' => "other{$number}",
                ]);
            }

            DB::table('automations')->insert($rows);
        }
    }

    /**
     * The queries for a message that selects one candidate but does not match its whole phrase.
     *
     * @param  string  $chatId
     * @return list<array{query: string, bindings: list<mixed>, time: float}>
     */
    private function queriesForBlockedMessage(string $chatId): array
    {
        $inboxes = $this->domain(InboxesApi::class);

        DB::flushQueryLog();

        DB::enableQueryLog();

        try {
            $inboxes->send($chatId, 'Blocked!');

            return DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_an_automation_that_says_its_own_word_goes_off_once_and_has_one_line_about_it(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        $this->sayingOn(SaidTriggerData::word('blocked'), 'Who is blocked?', $chat->id);
        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');

        $this->assertSame(['Blocked!', 'Who is blocked?'], $this->bodiesIn($chat->id));

        $this->assertSame([
            'stopped' => 1,
            'succeeded' => 1,
        ], $this->endings());

        $this->assertSame(2, ChatMark::query()->inInbox($chat->id)->count());
    }

    public function test_automations_that_set_each_other_off_stop_after_ten(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());

        for ($step = 1; $step <= ChainData::LIMIT + 1; $step++) {
            $next = $step + 1;

            $this->sayingOn(SaidTriggerData::word("step{$step}"), "step{$next}", $chat->id);
        }

        $this->domain(InboxesApi::class)->send($chat->id, 'step1');

        $this->assertCount(1 + ChainData::LIMIT, $this->bodiesIn($chat->id));

        $this->assertSame([
            'stopped' => 1,
            'succeeded' => ChainData::LIMIT,
        ], $this->endings());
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

        $this->assertSame([
            'stopped' => 1,
            'succeeded' => 1,
        ], $this->endings());

        $this->travel(1)->hours();

        $this->asActor($agent, function () use ($agent, $chat): void {
            $this->workInRun($agent, $chat->id);

            $this->domain(InboxesApi::class)->send($chat->id, 'Blocked by something new');
        });

        $this->assertSame([
            'stopped' => 1,
            'succeeded' => 2,
        ], $this->endings());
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

        $this->assertSame([
            'stopped' => 1,
            'succeeded' => 1,
        ], $this->endings());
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
     * @param  string  $chatId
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

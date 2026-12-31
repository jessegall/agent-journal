<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalTool;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunDeliveries;
use App\Engine\Sessions\RunTextKeeper;
use App\Engine\Settings\Settings;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Domain\Core\Agents\Support\ShownTextWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\ArraySharedValues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShownTextWriter::class)]
final class ShownTextWriterTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsOutsiders;

    /**
     * The most queries the write of words without a reply command takes.
     */
    private const int MOST_QUERIES = 27;

    private const string LINE = 'I look at the folder.';

    public function test_only_a_tool_that_writes_messages_is_looked_up_for_a_reply(): void
    {
        $writer = $this->app->make(ShownTextWriter::class);

        DB::enableQueryLog();

        foreach (['Read', 'Bash', JournalTool::hookNameOf('tasks_index')] as $tool) {
            $payload = ['tool_use_id' => 'one'];

            $writer->dropReplaced(new HookCall('PostToolUse', $payload, ToolType::Read, toolName: new Some($tool)));
        }

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_a_line_of_a_turn_the_journal_runs_stands_above_the_next_tool_once(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::LINE);

        $this->toolRequestOf($agent);
        $this->toolRequestOf($agent);

        $this->show($origin, 2, 'It is there.');

        $this->assertSame([self::LINE], $this->bodies());
        $this->assertSame(['It is there.'], $this->app->make(RunTextLog::class)->textsOf($origin));
        $this->assertSame(['text-1' => 21], $this->app->make(RunTextLog::class)->lengthsInMessagesOf($origin));
    }

    public function test_a_text_whose_write_is_undone_comes_with_the_next_tool_once(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::LINE);

        $failing = function () use ($agent): void {
            $this->toolRequestOf($agent);

            throw new RuntimeException('The walk fails.');
        };

        $this->assertThrows(static fn () => DB::transaction($failing), RuntimeException::class);
        $this->assertSame([], $this->bodies());

        $this->toolRequestOf($agent);
        $this->toolRequestOf($agent);

        $this->assertSame([self::LINE], $this->bodies());
    }

    public function test_a_line_before_a_tool_that_a_state_above_refuses_stands_in_the_chat_at_once(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $limit = $this->app->make(Settings::class)->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        foreach (range(1, $limit) as $use) {
            $this->shellRequestOf($agent, 'zork --fast build/out');
        }

        $this->show($origin, 1, self::LINE);

        $this->assertSame(HookDecision::Deny, $this->shellRequestOf($agent, 'ls')->decision);
        $this->assertSame([self::LINE], $this->bodies());
    }

    public function test_a_line_the_driver_tells_of_later_stands_where_it_was_written(): void
    {
        $agent = $this->agentActor();

        $this->runIn($agent, $this->actor());

        $this->freezeSecond();

        $this->toolRequestOf(
            $agent,
            ['journal_texts' => [[
                'id' => 'a',
                'text' => self::LINE,
                'secondsAgo' => 6,
            ]]],
        );

        $message = DB::table('messages')->sole();

        $this->assertSame(self::LINE, $message->body);
        $this->assertTrue(now()->subSeconds(6)->equalTo($message->created_at));
    }

    public function test_lines_between_tools_stand_in_the_chat_once_a_worker_handled_each_tool(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        // A worker knows the run from the hook alone.
        $this->app->make(Repository::class)->flush();

        $this->travel(10)->seconds();

        $this->freezeSecond();

        $writtenAt = now()->subSeconds(6);

        foreach ([self::LINE, 'It is there.'] as $number => $line) {
            $text = [
                'id' => "text-{$number}",
                'text' => $line,
                'secondsAgo' => 6,
            ];

            $this->handleRead($origin, [$text]);
        }

        $messages = DB::table('messages')->orderBy('id')->get();

        $this->assertSame([self::LINE, 'It is there.'], $messages->pluck('body')->all());
        $this->assertTrue($writtenAt->equalTo($messages[0]->created_at));
    }

    public function test_a_line_called_important_between_two_tools_is_kept_as_important_without_its_tag(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, "![[Important]]\n".self::LINE);

        $this->toolRequestOf($agent);

        $this->handleRead($origin, [[
            'id' => 'terminal',
            'text' => "![[Important]]\nIt is there.",
            'secondsAgo' => 0,
        ]]);

        $this->assertSame([self::LINE, 'It is there.'], $this->bodies());
        $this->assertSame([true, true], DB::table('messages')->orderBy('id')->pluck('is_important')->all());
    }

    public function test_a_reply_a_worker_handles_later_does_not_take_in_what_the_agent_wrote_after_it(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $texts = $this->app->make(RunTextLog::class);

        $this->travel(10)->seconds();

        $repliedAt = now();

        $this->travel(2)->seconds();

        $writtenAt = new Some(now()->toIso8601ZuluString('microsecond'));

        $this->travel(2)->seconds();

        $texts->noteReply($origin, [], new Some($repliedAt));

        $texts->add($origin, RunTextPieceData::new('after', 0, self::LINE, $writtenAt));

        $this->assertSame([self::LINE], $texts->textsOf($origin));
    }

    public function test_what_a_turn_wrote_until_it_was_stopped_stays_as_its_message(): void
    {
        $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->toolRequestOf($agent);

        $this->travel(2)->seconds();
        $this->freezeSecond();

        $stoppedAt = now();

        $this->show($origin, 1, self::LINE);
        $this->dispatch(new StopDriverRunCommand($origin->runId));
        $this->show($origin, 2, 'What came until its driver was gone.');

        $this->assertSame([], $this->bodies());

        $this->travel(3)->seconds();
        $this->dispatch(new EndDriverRunCommand($origin->runId));

        $this->assertSame([self::LINE, 'What came until its driver was gone.'], $this->bodies());
        $this->assertTrue($stoppedAt->greaterThanOrEqualTo(DB::table('messages')->max('created_at')));
        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($origin));
    }

    public function test_a_stopped_text_stays_above_the_message_that_was_sent_right_after_the_stop(): void
    {
        $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $agent = $this->agentActor();
        $user = $this->actor();
        $origin = $this->runIn($agent, $user);

        $this->show($origin, 1, self::LINE);
        $this->travel(2)->seconds();
        $this->dispatch(new StopDriverRunCommand($origin->runId));

        $inboxId = InboxSubject::inboxIdOf($origin->subject)->get();

        $this->asActor($user, fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Go on with this.'));

        $this->travel(3)->seconds();
        $this->dispatch(new EndDriverRunCommand($origin->runId));

        $order = DB::table('messages')->orderBy('created_at')->orderBy('id')->pluck('body')->all();

        // The journal adds that the run ended, as nothing runs behind it here.
        $this->assertSame([self::LINE, 'Go on with this.'], array_slice($order, 0, 2));
    }

    public function test_a_text_that_comes_in_only_after_the_stop_stands_above_it_too(): void
    {
        $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->freezeSecond();

        $stoppedAt = now();

        $this->dispatch(new StopDriverRunCommand($origin->runId));
        $this->show($origin, 1, self::LINE);

        $this->travel(3)->seconds();
        $this->dispatch(new EndDriverRunCommand($origin->runId));

        $this->assertSame([self::LINE], $this->bodies());
        $this->assertTrue($stoppedAt->greaterThanOrEqualTo(DB::table('messages')->sole()->created_at));
    }

    public function test_a_line_another_message_takes_in_while_its_write_waits_is_not_written_again(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $texts = $this->app->make(RunTextLog::class);

        $this->show($origin, 1, self::LINE);

        [$waiting] = $this->app->make(ShownTextWriter::class)->batchesOfStopped($origin);

        $texts->markWritten($origin, [self::LINE]);

        $this->assertSame([], iterator_to_array($waiting->steps));

        $this->show($origin, 2, 'It is there.');
        $this->toolRequestOf($agent);

        $this->assertSame(['It is there.'], $this->bodies());
    }

    public function test_a_line_that_two_write_at_the_same_moment_stands_in_the_chat_once_and_neither_waits(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::LINE);

        [$other] = $this->app->make(ShownTextWriter::class)->batchesOfStopped($origin);

        // The other one has read the line and not written it yet when the tool writes it.
        $write = $other->steps->current();

        $this->toolRequestOf($agent);
        $this->dispatch($write);

        $this->assertSame([self::LINE], $this->bodies());
    }

    public function test_a_tool_reads_the_texts_a_few_times_and_writes_none_when_the_agent_wrote_nothing(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $values = $this->app->make(ArraySharedValues::class);

        $this->show($origin, 1, self::LINE);

        $this->toolRequestOf($agent);

        $before = $values->requests;

        $this->toolRequestOf($agent);

        $this->assertLessThanOrEqual(5, $values->requests - $before);
    }

    public function test_a_line_stands_as_narration_where_another_agent_would_read_it(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->agentActor());

        $this->show($origin, 1, self::LINE);

        $this->toolRequestOf($agent);

        $this->assertSame([self::LINE], $this->bodies());
        $this->assertDatabaseHas('messages', [
            'body' => self::LINE,
            'is_narration' => true,
        ]);
        $this->assertDatabaseCount('awaited_readers', 0);
    }

    public function test_a_report_to_another_agent_takes_the_place_of_every_line_before_it(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->agentActor());

        $this->show($origin, 1, self::LINE);
        $this->toolRequestOf($agent);
        $this->show($origin, 2, 'The tests pass.');
        $this->replyIn($agent, $origin);

        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($origin));

        $this->travel(1)->seconds();
        $this->show($origin, 3, 'One thing more.');

        $this->assertSame(['One thing more.'], $this->app->make(RunTextLog::class)->textsOf($origin));
    }

    public function test_no_line_is_written_where_someone_of_another_journal_reads_along_also_not_of_a_stopped_turn(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->outsider());

        $this->show($origin, 1, self::LINE);
        $this->toolRequestOf($agent);

        $this->assertSame([], $this->bodies());
        $this->assertSame([], $this->app->make(ShownTextWriter::class)->batchesOfStopped($origin));
    }

    public function test_a_line_right_before_a_reply_in_the_inbox_is_not_written_also_with_journal_tools_between(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::LINE);
        $this->useJournalTool($agent, 'tasks_update');
        $this->replyIn($agent, $origin);
        $this->toolRequestOf($agent);

        $reported = ['journal_texts' => [[
            'id' => 'a',
            'text' => 'It is there.',
            'secondsAgo' => 2,
        ]]];

        $this->replyIn($agent, $origin, $reported);
        $this->show($origin, 2, 'It is there.');
        $this->toolRequestOf($agent, $reported);

        $this->assertSame([], $this->bodies());
        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($origin));

        $this->assertSame(
            [
                'text-1' => 21,
                'text-2' => 12,
            ],
            $this->app->make(RunTextLog::class)->lengthsInMessagesOf($origin),
        );
    }

    /**
     * @param  string  $tool
     * @param  list<string>  $written
     */
    #[TestWith(['ToolSearch', []])]
    #[TestWith(['Read', [self::LINE]])]
    public function test_a_line_before_a_reply_is_not_written_also_when_the_agent_first_loads_the_tool_it_replies_with(
        string $tool,
        array $written,
    ): void {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $tool,
        ], None::create());

        $this->show($origin, 1, self::LINE);
        $this->useJournalTool($agent, 'tasks_update');
        $this->asActor($agent, fn () => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)));
        $this->replyIn($agent, $origin);
        $this->toolRequestOf($agent);

        $this->assertSame($written, $this->bodies());
    }

    public function test_a_line_that_waited_for_a_reply_stands_where_it_was_written_once_the_agent_works_on(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->freezeSecond();

        $writtenAt = now();

        $this->show($origin, 1, self::LINE);
        $this->useJournalTool($agent, 'tasks_update');

        $this->assertSame([], $this->bodies());

        $this->travel(5)->seconds();
        $this->toolRequestOf($agent);
        $this->replyIn($agent, $origin);

        $message = DB::table('messages')->sole();

        $this->assertSame(self::LINE, $message->body);
        $this->assertTrue($writtenAt->equalTo($message->created_at));
    }

    public function test_only_the_newest_line_waits_for_a_reply(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::LINE);
        $this->useJournalTool($agent, 'documents_create');
        $this->show($origin, 2, 'It is there.');
        $this->replyIn($agent, $origin);

        $this->assertSame([self::LINE], $this->bodies());
        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($origin));
    }

    #[TestWith(['PostToolUse', false, true])]
    #[TestWith(['PostToolUse', true, false])]
    #[TestWith(['PreToolUse', false, false])]
    public function test_a_line_before_a_message_that_is_no_reply_in_the_inbox_stays(
        string $event,
        bool $isFailed,
        bool $isElsewhere,
    ): void {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $recipient = $isElsewhere ? 'agent:7' : (string) InboxSubject::inboxIdOf($origin->subject)->get();
        $payload = ['tool_input' => ['to' => $recipient]];

        $this->show($origin, 1, self::LINE);

        $this->journalHookOf($agent, 'PreToolUse', 'messages_create', $payload);
        $this->journalHookOf($agent, $event, 'messages_create', $payload, $isFailed);

        $this->toolRequestOf($agent);

        $this->assertSame([self::LINE], $this->bodies());
    }

    public function test_a_line_that_comes_in_after_the_tool_it_stood_before_finds_its_place(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $texts = $this->app->make(RunTextLog::class);

        $this->freezeSecond();

        $beforeWork = now()->toIso8601String();

        $this->travel(5)->seconds();
        $this->toolRequestOf($agent);
        $this->travel(5)->seconds();

        $beforeReply = now()->toIso8601String();

        $this->travel(5)->seconds();
        $this->replyIn($agent, $origin);
        $this->travel(5)->seconds();

        $afterReply = now()->toIso8601String();

        $this->travel(5)->seconds();

        $texts->add($origin, RunTextPieceData::new('replaced', 0, 'I reply.', new Some($beforeReply)));

        $this->assertSame([], $texts->textsOf($origin));

        $texts->add($origin, RunTextPieceData::new('worked', 0, self::LINE, new Some($beforeWork)));
        $texts->add($origin, RunTextPieceData::new('after', 0, 'It is there.', new Some($afterReply)));

        $this->replyIn($agent, $origin);

        $message = DB::table('messages')->sole();

        $this->assertSame(self::LINE, $message->body);
        $this->assertTrue(CarbonImmutable::parse($beforeWork)->equalTo($message->created_at));
        $this->assertSame([], $texts->textsOf($origin));
    }

    public function test_a_block_with_a_reply_command_goes_out_before_the_next_tool_once_and_the_rest_stays(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        [$otherId, $questionId] = $this->askedElsewhere($agent);

        $this->show($origin, 1, $this->taggedLine($otherId, $questionId));

        $this->toolRequestOf($agent);
        $this->toolRequestOf($agent);

        $this->assertSame(['Status?', 'On it.'], $this->bodiesIn($otherId));
        $this->assertSame(["Looking.\n\nBack to work."], $this->bodiesIn($this->inboxOf($origin)));
        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($origin));

        $this->assertDatabaseHas('messages', [
            'body' => 'On it.',
            'replies_to_message_id' => $questionId,
        ]);
    }

    public function test_a_block_with_a_reply_command_does_not_wait_for_a_reply_as_other_lines_do(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        [$otherId, $questionId] = $this->askedElsewhere($agent);

        $this->show($origin, 1, $this->taggedLine($otherId, $questionId));
        $this->useJournalTool($agent, 'tasks_update');

        $this->assertSame(['Status?', 'On it.'], $this->bodiesIn($otherId));
    }

    public function test_a_command_for_a_message_that_is_not_there_leaves_its_words_in_the_agents_chat(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        [$otherId] = $this->askedElsewhere($agent);

        $this->show($origin, 1, $this->taggedLine($otherId, (string) Str::ulid()));
        $this->toolRequestOf($agent);

        $this->assertSame(['Status?'], $this->bodiesIn($otherId));
        $this->assertSame(["Looking.\nOn it.\n\nBack to work."], $this->bodiesIn($this->inboxOf($origin)));
    }

    public function test_where_another_agent_reads_a_tagged_part_goes_out_at_once(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->agentActor());
        [$otherId, $questionId] = $this->askedElsewhere($agent);

        $this->show($origin, 1, $this->taggedLine($otherId, $questionId));
        $this->show($origin, 2, "![reply:inbox={$otherId}] Halfway.");
        $this->show($origin, 3, "Before.\n![reply:inbox={$otherId}] Mixed.\n![end]\nAfter.");

        $this->toolRequestOf($agent);

        $this->assertSame(['Status?', 'On it.', 'Halfway.', 'Mixed.'], $this->bodiesIn($otherId));
        $this->assertSame(["Looking.\n\nBack to work.", "Before.\n\nAfter."], $this->bodiesIn($this->inboxOf($origin)));

        $this->toolRequestOf($agent);

        $this->assertSame(['Status?', 'On it.', 'Halfway.', 'Mixed.'], $this->bodiesIn($otherId));
    }

    public function test_an_earlier_line_with_a_command_is_read_with_the_closing_words(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $reply = new TurnReply($origin, ["![reply:inbox={$this->inboxOf($origin)}] Halfway.", 'All done.']);

        $left = $this->app->make(ShownTextKeeper::class)->keepLines($this->inboxOf($origin), $reply);

        $this->assertSame($reply->text(), $left);
        $this->assertSame([], $this->bodies());
    }

    public function test_a_second_block_for_one_message_in_a_turn_is_a_second_message_there(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        [$otherId, $questionId] = $this->askedElsewhere($agent);

        $this->show($origin, 1, "![reply:inbox={$otherId},message={$questionId}] On it.");
        $this->toolRequestOf($agent);
        $this->show($origin, 2, "![reply:inbox={$otherId},message={$questionId}] Done now.");
        $this->toolRequestOf($agent);

        $this->assertSame(['Status?', 'On it.', 'Done now.'], $this->bodiesIn($otherId));
    }

    public function test_a_block_for_an_inbox_the_agent_is_no_member_of_stays_in_its_chat_and_it_is_told_why(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        [$closedId, $questionId] = $this->askedElsewhere($this->agentActor());

        $this->show($origin, 1, $this->taggedLine($closedId, $questionId));
        $this->toolRequestOf($agent);

        $this->assertSame(['Status?'], $this->bodiesIn($closedId));
        $this->assertSame(["Looking.\nOn it.\n\nBack to work."], $this->bodiesIn($this->inboxOf($origin)));

        $told = $this->toolRequestOf($agent)->context->getOrElse('');

        $this->assertStringContainsString(__('agents.prompts.tag_refused_inbox', ['inbox' => $closedId]), $told);
    }

    public function test_a_line_without_a_command_takes_no_more_queries_than_before_tags(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->toolRequestOf($agent);

        $this->show($origin, 1, self::LINE);

        $queries = $this->questionsOf(fn () => $this->toolRequestOf($agent));

        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($queries));
    }

    /**
     * A message with a tagged block between two lines.
     */
    private function taggedLine(string $inboxId, string $messageId): string
    {
        return "Looking.\n![reply:inbox={$inboxId},message={$messageId}]\nOn it.\n![end]\nBack to work.";
    }

    /**
     * Another inbox of the agent with a question of another agent in it: its id and the question's.
     *
     * @param  Actor  $agent
     * @return array{string, string}
     */
    private function askedElsewhere(Actor $agent): array
    {
        Queue::fake([ReplyToMessage::class]);

        $asker = $this->agentActor();
        $inbox = $this->sharedInbox($asker, $agent);

        $question = $this->asActor($asker, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Status?'));

        return [$inbox->id, $question->id];
    }

    /**
     * @param  RunOrigin  $origin
     * @return string
     */
    private function inboxOf(RunOrigin $origin): string
    {
        return InboxSubject::inboxIdOf($origin->subject)->get();
    }

    /**
     * @param  string  $inboxId
     * @return list<string>
     */
    private function bodiesIn(string $inboxId): array
    {
        return DB::table('messages')
            ->where('inbox_id', $inboxId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('body')
            ->all();
    }

    /**
     * A turn of the agent in an inbox it shares with the other one, which its hooks call with.
     */
    private function runIn(Actor $agent, Actor $other): RunOrigin
    {
        $inbox = $this->sharedInbox($other, $agent);

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        $this->app->make(CurrentRun::class)->enter($run);

        return DriverRun::query()->findOrFail($run->id)->origin();
    }

    /**
     * The answer to the agent's driver asking whether it may run the shell line.
     */
    private function shellRequestOf(Actor $agent, string $line): HookResponse
    {
        $shell = ShellCall::requested((string) Str::ulid(), $line);

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
        );

        return $this->asActor($agent, fn () => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)));
    }

    /**
     * Has a worker handle that the agent wants to read a file, with the texts its hook brought.
     *
     * @param  RunOrigin  $origin
     * @param  list<array<string, mixed>>  $texts
     */
    private function handleRead(RunOrigin $origin, array $texts): void
    {
        $payload = [
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Read',
            'tool_input' => ['file_path' => '/app/README.md'],
            'tool_use_id' => (string) Str::ulid(),
            'journal_texts' => $texts,
        ];

        $event = new HookEvent((string) Str::ulid(), $origin->runId, $payload, HookResponse::neutral());

        $this->seedHookEvent($origin->actorId, $event);

        $this->app->make(HookEventRunner::class)->handleWaiting($origin->actorId);
    }

    /**
     * Has the agent write a whole text of its turn.
     */
    private function show(RunOrigin $origin, int $number, string $words): void
    {
        $keeper = new RunTextKeeper($this->app->make(RunTextLog::class));

        $keeper->receive($origin, new TurnTextPiece(DriverTextType::Thinking, $number, 1, 'I wonder.', now()->toImmutable()));
        $keeper->receive($origin, new TurnTextPiece(DriverTextType::Reply, $number, 1, $words, now()->toImmutable()));
    }

    /**
     * Has the agent send a reply in the inbox of its run with its tool.
     *
     * @param  Actor  $agent
     * @param  RunOrigin  $origin
     * @param  array<string, mixed>  $payload  what else the hooks carry
     */
    private function replyIn(Actor $agent, RunOrigin $origin, array $payload = []): void
    {
        $name = 'mcp__journal__messages_create';
        $callId = (string) Str::ulid();
        $call = new HookCall('PreToolUse', ['tool_use_id' => $callId], ToolType::Journal, toolName: new Some($name));

        $finish = [
            ...$payload,
            'tool_use_id' => $callId,
        ];

        $this->journalHookOf($agent, 'PreToolUse', 'messages_create', $finish);

        $record = new RecordHookCallCommand($origin->runId, $call, HookResponse::neutral());
        $requestId = $this->dispatch($record)->id;

        $this->asActor($agent, fn () => $this->app->make(RunDeliveries::class)->record($requestId, $origin->subject));

        $this->journalHookOf($agent, 'PostToolUse', 'messages_create', $finish);
    }

    /**
     * Has the agent use a tool of the journal, from its request to its end.
     *
     * @param  Actor  $agent
     * @param  string  $name
     * @param  array<string, mixed>  $payload
     */
    private function useJournalTool(Actor $agent, string $name, array $payload = []): void
    {
        $this->journalHookOf($agent, 'PreToolUse', $name, $payload);
        $this->journalHookOf($agent, 'PostToolUse', $name, $payload);
    }

    /**
     * Has the agent's driver call a hook about a tool of the journal.
     *
     * @param  Actor  $agent
     * @param  string  $event
     * @param  string  $name
     * @param  array<string, mixed>  $payload
     * @param  bool  $isFailed
     */
    private function journalHookOf(
        Actor $agent,
        string $event,
        string $name,
        array $payload,
        bool $isFailed = false,
    ): void {
        $toolName = new Some("mcp__journal__{$name}");
        $call = new HookCall($event, $payload, ToolType::Journal, toolName: $toolName, isFailedTool: $isFailed);

        $this->asActor($agent, fn () => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)));
    }

    /**
     * The bodies of every message, oldest first.
     *
     * @return list<string>
     */
    private function bodies(): array
    {
        return DB::table('messages')->orderBy('created_at')->orderBy('id')->pluck('body')->all();
    }
}

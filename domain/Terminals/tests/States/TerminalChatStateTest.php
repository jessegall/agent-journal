<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Enums\CutOffCause;
use Domain\Terminals\Events\CopyKeptReported;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Events\TerminalTurnCutOff;
use Domain\Terminals\Jobs\NameLostSchedules;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\States\TerminalChatState;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalChatState::class)]
final class TerminalChatStateTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string TYPED = 'Please rename the folder.';

    /**
     * The sample prompt with a reminder Claude put in.
     */
    private const string REMINDER = 'Go on <system-reminder>Remember.</system-reminder>';

    /**
     * The sample prompt that reports one of Claude's background tasks.
     */
    private const string TASK_NOTIFICATION = '<task-notification>done</task-notification>';

    /**
     * The line the journal's channel passed on, as Claude Code 2.1.352 gave it to its hook.
     */
    private const string CHANNEL_LINE = "<channel source=\"journal-channel\">\n[journal] A message is waiting for you in the journal.\n</channel>";

    public function test_a_typed_prompt_becomes_the_users_message_and_the_agent_has_read_it(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => self::TYPED]);

        $messages = $this->messagesOf($chat);

        $this->assertCount(1, $messages);
        $this->assertSame(self::TYPED, $messages[0]->body);
        $this->assertSame($chat->owner_id, $messages[0]->actorId);

        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);

        $actual = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->inbox_id)->unreadBy($agent), new MessageHeaders())
            ->keys()
            ->all();

        $this->assertSame(
            [],
            $actual,
        );
    }

    public function test_only_a_prompt_the_user_typed_between_turns_empties_what_the_turn_counted_for(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));
        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => self::TASK_NOTIFICATION]);
        $this->receivedHook($run->id, $chat, 'Stop', []);
        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => JournalPrompt::of('A process ended.')]);
        $this->receivedHook($run->id, $chat, 'Stop', []);

        $this->assertCount(2, DriverRun::query()->findOrFail($run->id)->subjects());

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => self::TYPED]);

        $this->assertCount(1, DriverRun::query()->findOrFail($run->id)->subjects());

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));
        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => self::TYPED]);

        $this->assertCount(2, DriverRun::query()->findOrFail($run->id)->subjects());
    }

    public function test_the_line_the_journal_typed_to_wake_the_driver_is_not_written(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => JournalPrompt::of(__('agents.prompts.message_waiting'))]);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    public function test_a_prompt_the_driver_sent_itself_on_a_schedule_is_not_written_and_a_typed_one_still_is(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', [
            'prompt' => 'Wake up and go on.',
            'prompt_id' => 'scheduled-prompt',
            'journal_scheduled_prompts' => ['scheduled-prompt'],
        ]);

        $this->hook($chat, 'UserPromptSubmit', [
            'prompt' => self::TYPED,
            'prompt_id' => 'typed-prompt',
            'journal_scheduled_prompts' => ['scheduled-prompt'],
        ]);

        $this->assertSame([self::TYPED], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_the_prompt_of_a_cron_job_the_agent_made_or_listed_is_not_written(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $made = [
            'cron' => '7 * * * *',
            'prompt' => 'Wake up and go on.',
        ];

        $listed = ['jobs' => [[
            'id' => 'c5186f29',
            'prompt' => 'Look at the build.',
        ]]];

        $this->usedTool($chat, 'CronCreate', ['tool_input' => $made]);
        $this->usedTool($chat, 'CronList', ['tool_response' => $listed]);

        foreach (['Wake up and go on.', self::TYPED, 'Look at the build.'] as $prompt) {
            $this->hook($chat, 'UserPromptSubmit', ['prompt' => $prompt]);
        }

        $this->assertSame([self::TYPED], array_column($this->messagesOf($chat), 'body'));
    }

    public function test_a_terminal_that_started_again_has_the_agent_told_once_what_it_scheduled(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $made = [
            'cron' => '7 * * * *',
            'prompt' => 'Wake up and go on.',
        ];

        $this->usedTool($chat, 'CronCreate', ['tool_input' => $made]);

        Queue::fake([NameLostSchedules::class]);

        $this->startTerminalAgain($chat, 'a-second-token');
        $this->startTerminalAgain($chat, 'a-third-token');

        Queue::assertPushed(NameLostSchedules::class, 1);

        Queue::assertPushed(
            NameLostSchedules::class,
            static fn (NameLostSchedules $job): bool => $job->prompts === ['Wake up and go on.'],
        );
    }

    public function test_a_typed_prompt_that_quotes_the_journals_line_is_written_as_typed(): void
    {
        $chat = $this->chat();
        $quote = implode(' ', ['Why?', __('agents.prompts.message_waiting')]);

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => $quote]);

        $this->assertSame($quote, $this->messagesOf($chat)[0]->body);
    }

    public function test_notices_and_claudes_own_feedback_are_not_written(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '[journal] A message is waiting.']);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => self::TASK_NOTIFICATION]);

        $this->hook(
            $chat,
            'UserPromptSubmit',
            ['prompt' => '<agent-message from="a63b">The panels are done.</agent-message>'],
        );

        $this->hook(
            $chat,
            'UserPromptSubmit',
            ['prompt' => '<cross-session-message from="x">Hi.</cross-session-message>'],
        );

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => self::REMINDER]);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => self::CHANNEL_LINE]);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '  ']);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    public function test_a_codex_prompt_that_quotes_claudes_markers_is_written_as_typed(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => self::REMINDER]);

        $messages = $this->messagesOf($chat);

        $this->assertCount(1, $messages);
        $this->assertSame(self::REMINDER, $messages[0]->body);
    }

    public function test_a_typed_prompt_is_no_reply_of_a_turn(): void
    {
        Event::fake([TurnReplyWritten::class]);

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->receivedHook($run->id, $chat, 'UserPromptSubmit', ['prompt' => self::TYPED]);

        Event::assertNotDispatched(TurnReplyWritten::class);
    }

    public function test_news_waits_for_the_agent_and_only_a_kept_copy_starts_it(): void
    {
        Queue::fake([StartWithNotice::class]);

        $recipient = $this->chat()->agent_actor_id;
        $held = [];

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = $event->text;
        });

        event(TerminalNewsReported::ofNotice(new MachineRunNotice($recipient, 'machine:1', 'The machine is away.')));

        $this->assertSame(['The machine is away.'], $held);
        Queue::assertNotPushed(StartWithNotice::class);

        event(CopyKeptReported::ofNotice(new MachineRunNotice($recipient, 'copy:1', 'The copy is kept.')));

        $this->assertSame(['The machine is away.', 'The copy is kept.'], $held);
    }

    public function test_an_agent_whose_turn_a_refused_login_cut_off_gets_the_line_to_go_on(): void
    {
        Queue::fake([StartWithNotice::class]);

        $chat = $this->chat();
        $held = [];

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = $event->text;
        });

        event(new TerminalTurnCutOff($chat->id, $chat->agent_actor_id));

        $this->assertSame([__('terminals.prompts.account_change.turn_cut_off')], $held);
    }

    public function test_an_agent_whose_program_ended_during_a_turn_hears_that_its_run_was_cut_off(): void
    {
        Queue::fake([StartWithNotice::class]);

        $chat = $this->chat();
        $held = [];

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = $event->text;
        });

        event(new TerminalTurnCutOff($chat->id, $chat->agent_actor_id, CutOffCause::ProgramEnded));

        $this->assertSame([__('terminals.prompts.program_ended.turn_cut_off')], $held);
    }

    /**
     * @return TerminalChat
     */
    private function chat(): TerminalChat
    {
        $run = $this->startedChat();

        return TerminalChat::query()->forRun($run->id)->firstOrFail();
    }

    /**
     * @param  TerminalChat  $chat
     * @return list<MessageContract>
     */
    private function messagesOf(TerminalChat $chat): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->inbox_id)->first(20))
            ->values()
            ->all();
    }

    /**
     * @param  TerminalChat  $chat
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function hook(TerminalChat $chat, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }

    /**
     * Reports to the journal that the agent used the tool.
     *
     * @param  TerminalChat  $chat
     * @param  string  $toolName
     * @param  array<string, mixed>  $payload
     */
    private function usedTool(TerminalChat $chat, string $toolName, array $payload): void
    {
        $call = new HookCall('PostToolUse', $payload, ToolType::Other, toolName: new Some($toolName));

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }

    /**
     * Sends the hook call through the run, as the driver's request to the journal does.
     *
     * @param  string  $runId
     * @param  TerminalChat  $chat
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function receivedHook(string $runId, TerminalChat $chat, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());
        $agent = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);

        $this->asActor($agent, function () use ($runId, $call): void {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            $this->dispatch(new ReceiveHookCallCommand($runId, $call));
        });
    }
}

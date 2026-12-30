<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunSessionEvent;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Dto\ChatNotice;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RefuseTerminalChatContinuation\RefuseTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\RefuseTerminalChatContinuationData;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Events\MachineRunEvent;
use Domain\Terminals\Events\TerminalWaitEvent;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Tests\Concerns\AsksInTerminals;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Concerns\SignsTerminals;
use Domain\Terminals\Tests\Concerns\WaitsForOwner;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalChatNotice::class)]
final class TerminalChatNoticeTest extends EngineTestCase
{
    use AsksInTerminals;
    use DispatchesLocalAgents;
    use SeedsInbox;
    use SignsTerminals;
    use WaitsForOwner;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_a_second_chat_of_the_agent_speaks_of_the_terminal_it_works_in(): void
    {
        $run = $this->startedChat();
        $terminal = TerminalChat::query()->forRun($run->id)->sole();
        $agent = $this->app->make(ActorResolver::class)->actorOf($terminal->agent_actor_id);
        $secondId = $this->openInbox('Lamps', [$agent])->id;
        $notices = $this->app->make(TerminalChatNotice::class);

        $this->assertTrue($notices->noticeOf($secondId, $terminal->agent_actor_id)->isEmpty());

        $this->dispatch(new EndDriverRunCommand($run->id));

        $notice = $notices->noticeOf($secondId, $terminal->agent_actor_id)->get();

        $this->assertSame(__('terminals.chat_notice.offline'), $notice->text);
        $this->assertStringContainsString($terminal->inbox_id, $notice->command->get());
    }

    public function test_a_terminal_that_waits_is_allowed_in_the_line_and_the_command_comes_back_once_it_is_denied(): void
    {
        $chat = $this->waitingChat();
        $waiting = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.waiting', ['machine' => 'laptop']), $waiting->text);
        $this->assertSame(__('terminals.continuation.code', ['code' => 'ABC123']), $waiting->detail->get());
        $this->assertSame(__('terminals.continuation.allow'), $waiting->action->get()->label);
        $this->assertSame(__('terminals.continuation.deny'), $waiting->refusal->get()->label);
        $this->assertTrue($waiting->command->isEmpty());

        $refusal = RefuseTerminalChatContinuationData::new('ABC123');

        $this->dispatch(new RefuseTerminalChatContinuationCommand($chat->id, $refusal));

        $offline = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.offline'), $offline->text);
        $this->assertTrue($offline->command->isDefined());
        $this->assertTrue($offline->action->isEmpty());
    }

    public function test_a_terminal_that_only_went_quiet_lets_another_be_allowed_in_the_line_too(): void
    {
        $chat = $this->terminalChat();

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();
        $this->requestWith($chat, 'ABC123');

        $this->assertSame(
            __('terminals.chat_notice.waiting', ['machine' => 'laptop']),
            $this->noticeOf($chat)->get()->text,
        );
    }

    public function test_an_allowed_terminal_connects_until_it_took_up_the_chat(): void
    {
        $chat = $this->waitingChat();
        $allow = AllowTerminalChatContinuationData::new('ABC123');

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $allow));

        $coming = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.coming'), $coming->text);
        $this->assertTrue($coming->command->isEmpty());

        $this->dispatch(new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            DriverRun::hashOf('a-new-token'),
            self::proofOf('ABC123'),
        ));

        $this->assertTrue($this->noticeOf($chat)->isEmpty());
    }

    public function test_a_later_terminal_shows_its_own_code_and_one_that_waited_too_long_none(): void
    {
        $chat = $this->waitingChat();

        $this->requestWith($chat, 'XYZ789');

        $this->assertSame(
            __('terminals.continuation.code', ['code' => 'XYZ789']),
            $this->noticeOf($chat)->get()->detail->get(),
        );

        $this->travel(TerminalChat::CONTINUE_MINUTES + 1)->minutes();

        $this->assertSame(__('terminals.chat_notice.offline'), $this->noticeOf($chat)->get()->text);
    }

    public function test_another_user_of_the_chat_sees_the_terminal_wait_without_allow_and_deny(): void
    {
        $chat = $this->waitingChat();
        $notice = $this->asActor($this->newActor(), fn (): ChatNotice => $this->noticeOf($chat)->get());

        $this->assertSame(__('terminals.chat_notice.waiting', ['machine' => 'laptop']), $notice->text);
        $this->assertTrue($notice->action->isEmpty());
        $this->assertTrue($notice->refusal->isEmpty());
    }

    public function test_only_a_chat_with_a_waiting_terminal_waits_and_hears_of_it(): void
    {
        $chat = $this->waitingChat();
        $talk = $this->openInbox('Talk', [$this->actor()]);
        $notices = $this->app->make(TerminalChatNotice::class);
        $place = RecordReference::to(Inbox::class, $chat->inbox_id);

        $events = [
            DataResolver::broadcastNameAt(TerminalWaitEvent::class, $place),
            DataResolver::broadcastNameAt(MachineRunEvent::class, $place),
            DataResolver::broadcastNameAt(DriverRunSessionEvent::class, $place),
        ];

        $this->assertSame([$chat->inbox_id], $notices->waitingAmong([$chat->inbox_id, $talk->id]));
        $this->assertSame($events, $notices->reloadEventsOf([$chat->inbox_id, $talk->id]));
    }

    public function test_the_page_of_a_chat_shows_the_line_and_marks_its_tab_and_docks_nothing(): void
    {
        $chat = $this->waitingChat();

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.notice.detail', __('terminals.continuation.code', ['code' => 'ABC123']))
            ->where('layout.tabs.0.isWaiting', true)
            ->has('dock.items', 0));
    }

    public function test_a_question_in_the_terminal_shows_above_the_chat_on_its_tab_and_below_the_box(): void
    {
        $chat = $this->askingChat();

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.notice.text', __('terminals.chat_notice.question', ['question' => 'Which colour?']))
            ->where('layout.notice.detail', __('terminals.chat_notice.answer_in_terminal'))
            ->where('layout.tabs.0.isWaiting', true)
            ->where('agentBar.workingLabel', __('chat.agent_bar.needs_you'))
            ->where('agentBar.thinkingLabel', __('chat.agent_bar.needs_you')));

        $this->dispatch(new EndTerminalQuestionCommand($chat->id));

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.notice', null)
            ->where('layout.tabs.0.isWaiting', false)
            ->where('agentBar.workingLabel', __('chat.agent_bar.working_label')));
    }

    public function test_a_terminal_that_updates_by_itself_is_named_only_once_it_is_late_with_what_it_waits_for(): void
    {
        $chat = $this->terminalChat();

        $this->signWith(self::TOKEN, self::olderFiles('always'));
        $this->assertTrue($this->noticeOf($chat)->isEmpty());

        $this->travel(TerminalUpdateLog::LATE_MINUTES + 1)->minutes();
        $this->signWith(self::TOKEN, self::olderFiles('always'));
        $this->assertSame(__('terminals.chat_notice.still_downloading'), $this->noticeOf($chat)->get()->text);

        $this->signWith(self::TOKEN, self::waitsForRestart());

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.restarts_when_untyped'), $notice->text);
        $this->assertTrue($notice->command->isEmpty());
        $this->assertTrue($notice->action->isEmpty());

        $this->signWith(self::TOKEN);
        $this->assertTrue($this->noticeOf($chat)->isEmpty());
    }

    #[WritesRecords('a turn in a terminal, which only its program reports')]
    public function test_a_late_terminal_of_an_agent_in_a_turn_says_it_waits_for_the_turn(): void
    {
        $chat = $this->terminalChat();
        DriverRun::query()->whereKey($chat->driver_run_id)->update(['is_in_turn' => true]);

        $this->signWith(self::TOKEN, self::waitsForRestart());
        $this->assertTrue($this->noticeOf($chat)->isEmpty());

        $this->travel(TerminalUpdateLog::LATE_MINUTES + 1)->minutes();
        $this->signWith(self::TOKEN, self::waitsForRestart());

        $this->assertSame(__('terminals.chat_notice.restarts_after_turn'), $this->noticeOf($chat)->get()->text);
    }

    public function test_a_run_without_a_terminal_window_has_no_terminal_update_notice(): void
    {
        $parent = $this->startedParent();
        $assignment = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];

        $this->signWith($start->token, self::olderFiles('always'));

        $chat = TerminalChat::query()->inInbox($assignment->inboxId)->sole();
        $this->assertTrue($this->noticeOf($chat)->isEmpty());
    }

    public function test_the_chat_of_a_user_who_did_not_choose_offers_a_button_that_asks_in_the_terminal(): void
    {
        $chat = $this->terminalChat();
        $asking = self::olderFiles('ask', [__('terminals.requests.sign.question_header') => 'yes']);

        $this->signWith(self::TOKEN, $asking)->assertHeaderMissing(__('terminals.update_offer.question_header'));

        $action = $this->noticeOf($chat)->get()->action->get();

        $this->assertSame(__('terminals.chat_notice.update'), $action->label);

        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));
        $this->assertTrue($this->noticeOf($chat)->get()->isBusy);

        $this->signWith(self::TOKEN, $asking)->assertHeader(__('terminals.update_offer.question_header'), 'yes');
        $this->assertSame(__('terminals.chat_notice.asking'), $this->noticeOf($chat)->get()->text);

        $this->signWith(self::TOKEN, $asking)->assertHeaderMissing(__('terminals.update_offer.question_header'));
        $this->assertFalse($this->noticeOf($chat)->get()->isBusy);
        $this->assertTrue($this->noticeOf($chat)->get()->action->isDefined());
    }

    public function test_the_button_stays_busy_until_the_terminal_says_the_question_is_there(): void
    {
        $chat = $this->terminalChat();
        $asking = self::olderFiles('ask', [
            __('terminals.requests.sign.question_header') => 'yes',
            TerminalSignRequest::TELLS_QUESTION_HEADER => 'yes',
        ]);
        $this->signWith(self::TOKEN, $asking);
        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));

        $this->signWith(self::TOKEN, $asking)->assertHeader(__('terminals.update_offer.question_header'), 'yes');
        $this->signWith(self::TOKEN, $asking)->assertHeaderMissing(__('terminals.update_offer.question_header'));
        $this->assertTrue($this->noticeOf($chat)->get()->isBusy);

        $this->withToken(self::TOKEN)->post(route('terminals.sign'), headers: [
            TerminalSignRequest::UPDATE_QUESTION_HEADER => 'shown',
        ])->assertNoContent();
        $this->signWith(self::TOKEN, $asking);

        $this->assertSame(__('terminals.chat_notice.asking'), $this->noticeOf($chat)->get()->text);

        $this->withToken(self::TOKEN)->post(route('terminals.sign'), headers: [
            TerminalSignRequest::UPDATE_QUESTION_HEADER => 'closed',
        ])->assertNoContent();

        $this->assertFalse($this->noticeOf($chat)->get()->isBusy);
        $this->assertTrue($this->noticeOf($chat)->get()->action->isDefined());
    }

    public function test_a_terminal_that_cannot_show_the_question_gets_the_command_that_asks_it(): void
    {
        $chat = $this->terminalChat();

        $this->signWith(self::TOKEN, self::olderFiles('ask'));

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.updates_command'), $notice->command->get());
        $this->assertTrue($notice->action->isEmpty());
    }

    public function test_the_chat_names_why_the_files_did_not_come(): void
    {
        $chat = $this->terminalChat();

        $this->signWith(self::TOKEN, self::olderFiles('always', [TerminalSignRequest::FAILURE_HEADER => 'damaged']));

        $this->assertSame(
            __('terminals.chat_notice.update_failed', ['reason' => UpdateFailure::Damaged->label()]),
            $this->noticeOf($chat)->get()->text,
        );
    }

    public function test_only_a_terminal_without_the_question_or_one_that_did_not_come_back_is_to_be_opened_again(): void
    {
        $chat = $this->terminalChat();

        $this->signWith(self::TOKEN, [TerminalSignRequest::DIGEST_HEADER => 'older']);

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.older_files'), $notice->text);
        $this->assertStringContainsString($chat->inbox_id, $notice->command->get());

        $this->withToken(self::TOKEN)->post(route('terminals.end'), ['restart' => 'unstarted'])->assertNoContent();

        $this->assertSame(
            __('terminals.chat_notice.restart_failed', ['reason' => UpdateFailure::Unstarted->label()]),
            $this->noticeOf($chat)->get()->text,
        );
    }

    public function test_the_chat_says_so_when_the_setting_is_off(): void
    {
        $chat = $this->terminalChat();

        $this->dispatch(new UpdateSettingCommand(TerminalUpdateOffer::SETTING, false));
        $this->signWith(self::TOKEN, self::olderFiles('always'));

        $this->assertSame(__('terminals.chat_notice.updates_off'), $this->noticeOf($chat)->get()->text);
    }

    /**
     * A chat whose terminal runs now.
     */
    private function terminalChat(): TerminalChat
    {
        return TerminalChat::query()->forRun($this->startedChat(self::TOKEN)->id)->sole();
    }

    /**
     * What the chat says of its terminal.
     *
     * @param  TerminalChat  $chat
     * @return Option<ChatNotice>
     */
    private function noticeOf(TerminalChat $chat): Option
    {
        return $this->app->make(TerminalChatNotice::class)->noticeOf($chat->inbox_id, $chat->agent_actor_id);
    }
}

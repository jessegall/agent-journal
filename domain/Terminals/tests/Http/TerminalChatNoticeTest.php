<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Chat\Dto\ChatNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Tests\Concerns\SignsTerminals;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TerminalChatNotice::class)]
final class TerminalChatNoticeTest extends EngineTestCase
{
    use SignsTerminals;
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_a_second_chat_of_the_agent_speaks_of_the_terminal_it_works_in(): void
    {
        $run = $this->startedChat();
        $terminal = TerminalChat::query()->forRun($run->id)->sole();
        $agent = $this->app->make(ActorResolver::class)->actorOf($terminal->agent_actor_id);
        $secondId = $this->domain(InboxesApi::class)->create(label: 'Lamps', members: [$agent])->id;
        $notices = $this->app->make(TerminalChatNotice::class);

        $this->assertTrue($notices->noticeOf($secondId, $terminal->agent_actor_id)->isEmpty());

        $this->dispatch(new EndDriverRunCommand($run->id));

        $notice = $notices->noticeOf($secondId, $terminal->agent_actor_id)->get();

        $this->assertSame(__('terminals.chat_notice.offline'), $notice->text);
        $this->assertStringContainsString($terminal->inbox_id, $notice->command->get());
    }

    public function test_a_chat_whose_user_chose_always_says_that_its_terminal_updates_by_itself(): void
    {
        $chat = $this->terminalChat();

        $this->signWith(self::TOKEN, self::olderFiles('always'));
        $this->assertSame(__('terminals.chat_notice.updating'), $this->noticeOf($chat)->get()->text);

        $this->signWith(self::TOKEN, self::waitsForRestart());

        $notice = $this->noticeOf($chat)->get();

        $this->assertSame(__('terminals.chat_notice.restarting'), $notice->text);
        $this->assertTrue($notice->command->isEmpty());
        $this->assertTrue($notice->action->isEmpty());

        $this->signWith(self::TOKEN);
        $this->assertTrue($this->noticeOf($chat)->isEmpty());
    }

    public function test_the_chat_of_a_user_who_did_not_choose_offers_a_button_that_asks_in_the_terminal(): void
    {
        $chat = $this->terminalChat();
        $asking = self::olderFiles('ask', [TerminalSignRequest::QUESTION_HEADER => 'yes']);

        $this->signWith(self::TOKEN, $asking)->assertHeaderMissing(TerminalUpdateOffer::QUESTION_HEADER);

        $action = $this->noticeOf($chat)->get()->action->get();

        $this->assertSame(__('terminals.chat_notice.update_by_itself'), $action->label);

        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));
        $this->assertSame(__('terminals.chat_notice.asking'), $this->noticeOf($chat)->get()->text);

        $this->signWith(self::TOKEN, $asking)->assertHeader(TerminalUpdateOffer::QUESTION_HEADER, 'yes');
        $this->signWith(self::TOKEN, $asking)->assertHeaderMissing(TerminalUpdateOffer::QUESTION_HEADER);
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

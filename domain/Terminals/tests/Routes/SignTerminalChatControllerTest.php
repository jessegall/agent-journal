<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Controllers\SignTerminalChatController;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Tests\Concerns\AsksInTerminals;
use Domain\Terminals\Tests\Concerns\SignsTerminals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SignTerminalChatController::class)]
final class SignTerminalChatControllerTest extends EngineTestCase
{
    use AsksInTerminals;
    use SignsTerminals;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_a_sign_of_the_driver_keeps_its_chat_connected(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $this->withToken(self::TOKEN)->post(route('terminals.sign'))->assertNoContent();

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertTrue($chat->connected_until->isFuture());
    }

    public function test_a_question_the_user_left_in_the_terminal_ends_with_the_sign_that_says_so(): void
    {
        $chat = $this->askingChat();

        $this->signWith('a-terminal-token');
        $this->assertTrue($chat->fresh()->open_question->isDefined());

        $this->signWith('a-terminal-token', [TerminalSignRequest::ENDED_ASKING_HEADER => 'yes']);
        $this->assertTrue($chat->fresh()->open_question->isEmpty());
    }

    public function test_a_sign_that_names_a_screen_of_the_driver_shows_that_the_agent_needs_its_user(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->signWith(self::TOKEN, [
            TerminalSignRequest::SCREEN_QUESTION_HEADER => 'Accept the new terms? / No / Yes',
        ]);

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertSame('Accept the new terms? / No / Yes', $chat->open_question->get());
    }

    public function test_a_terminal_that_stands_as_at_its_last_sign_changes_nothing_in_its_chat(): void
    {
        $this->startedChat(self::TOKEN);
        $this->recordEvents();

        $this->signWith(self::TOKEN, self::olderFiles('always'));
        $this->signWith(self::TOKEN, self::olderFiles('always'));

        $this->assertRaisedTimes(TerminalUpdateChanged::class, 1);
    }

    public function test_a_sign_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.sign'))->assertUnauthorized();
    }

    public function test_the_answer_names_the_files_of_the_journal_until_the_setting_is_off(): void
    {
        $this->startedChat(self::TOKEN);

        $digest = $this->app->make(TerminalBundle::class)->digest();

        $this->signWith(self::TOKEN, self::olderFiles('always'))
            ->assertHeader(TerminalSignRequest::DIGEST_HEADER, $digest);

        $this->dispatch(new UpdateSettingCommand(TerminalUpdateOffer::SETTING, false));

        $this->signWith(self::TOKEN, self::olderFiles('always'))->assertHeaderMissing(TerminalSignRequest::DIGEST_HEADER);
    }

    public function test_an_older_terminal_that_says_it_needs_a_restart_gets_none(): void
    {
        $this->startedChat(self::TOKEN);

        $sign = $this->signWith(self::TOKEN, self::ofAnOlderTerminalThatWaitsForRestart());

        $sign->assertHeaderMissing('Journal-Restart');
    }
}

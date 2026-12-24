<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Options\Option;
use Domain\Chat\Dto\ChatNotice;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Controllers\SignTerminalChatController;
use Domain\Terminals\Http\Extensions\TerminalChatNotice;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SignTerminalChatController::class)]
final class SignTerminalChatControllerTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_a_sign_of_the_driver_keeps_its_chat_connected(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $this->withToken(self::TOKEN)->post(route('terminals.sign'))->assertNoContent();

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertTrue($chat->connected_until->isFuture());
    }

    public function test_a_sign_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.sign'))->assertUnauthorized();
    }

    public function test_the_chat_says_so_while_its_terminal_works_with_older_files(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->sign('older');
        $this->assertSame(__('terminals.chat_notice.older_files'), $this->noticeOf($chat)->get()->text);

        $this->sign($this->app->make(TerminalBundle::class)->digest());
        $this->assertTrue($this->noticeOf($chat)->isEmpty());
    }

    /**
     * A sign of the terminal that works with the files of the digest.
     */
    private function sign(string $digest): void
    {
        $this->withToken(self::TOKEN)
            ->post(route('terminals.sign'), headers: [TerminalSignRequest::DIGEST_HEADER => $digest])
            ->assertNoContent();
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

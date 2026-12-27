<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawTerminalChatContinuationController::class)]
final class WithdrawTerminalChatContinuationControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string TOKEN = 'a-terminal-token';

    public function test_only_the_terminal_with_the_secret_and_the_key_of_the_folder_ends_its_wait(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $continueAddress = route('terminals.chats.continue', $chat->id);
        $secret = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->json('secret');
        $address = route('terminals.chats.withdraw', $chat->id);

        $this->withExceptionHandling();

        $this->withToken('no-key')->postJson($address, ['secret' => $secret])->assertUnauthorized();
        $this->withToken($key)->postJson($address, ['secret' => str_repeat('0', 64)])->assertNoContent();
        $this->assertTrue($chat->fresh()->isWaitingForOwner());

        $this->withToken($key)->postJson($address, ['secret' => $secret])->assertNoContent();
        $this->assertFalse($chat->fresh()->isWaitingForOwner());
    }

    /**
     * The key of a linked folder with a chat started from it and closed again.
     */
    private function folderWithClosedChat(): string
    {
        $key = $this->linkedFolderKey($this->actor());

        $chat = [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();
        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        return $key;
    }

    /**
     * The closed chat of the folder.
     */
    private static function closedChat(): TerminalChat
    {
        return TerminalChat::query()->withStartCode('a1b2c3')->firstOrFail();
    }
}

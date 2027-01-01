<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Http\Controllers\ReconnectTerminalChatController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReconnectTerminalChatController::class)]
final class ReconnectTerminalChatControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string TOKEN = 'a-terminal-token';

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

    private const string NEW_TOKEN = 'a-new-terminal-token';

    public function test_an_allowed_terminal_goes_on_with_the_chat_its_new_token_opens(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $continueAddress = route('terminals.chats.continue', $chat->id);
        $secret = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->json('secret');

        $data = AllowTerminalChatContinuationData::new($chat->fresh()->continue_code->get());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

        $reconnect = [
            'secret' => $secret,
            'version' => 1,
            'token_digest' => DriverRun::hashOf(self::NEW_TOKEN),
        ];

        $reconnectAddress = route('terminals.chats.reconnect', $chat->id);

        $this->withToken($key)->withHeaders([
            'Journal-Machine-Mark' => str_repeat('a', 32),
            'Journal-Machine-Start' => 'boot-42',
        ])->postJson($reconnectAddress, $reconnect)->assertOk()->assertJson([
            'driverLabel' => 'Codex',
            'deliveryMethod' => DeliveryMethod::Queue->value,
        ]);

        $run = DriverRun::query()->withToken(self::NEW_TOKEN)->firstOrFail();

        $this->assertSame($run->id, $chat->fresh()->driver_run_id);
        $this->assertSame('boot-42', $chat->fresh()->machine_start->get());
    }

    public function test_a_terminal_waits_while_its_owner_has_not_allowed_it(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $continueAddress = route('terminals.chats.continue', $chat->id);
        $secret = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->json('secret');

        $reconnect = [
            'secret' => $secret,
            'version' => 1,
            'token_digest' => DriverRun::hashOf(self::NEW_TOKEN),
        ];

        $reconnectAddress = route('terminals.chats.reconnect', $chat->id);

        $this->withToken($key)->postJson($reconnectAddress, $reconnect)->assertAccepted();
    }

    public function test_a_terminal_whose_place_a_later_one_took_gets_a_conflict(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $continueAddress = route('terminals.chats.continue', $chat->id);
        $secret = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->json('secret');

        $this->withToken($key)->postJson($continueAddress, ['machine' => 'desktop'])->assertOk();
        $this->withExceptionHandling();

        $this->withToken($key)->postJson(route('terminals.chats.reconnect', $chat->id), [
            'secret' => $secret,
            'version' => 1,
            'token_digest' => DriverRun::hashOf(self::NEW_TOKEN),
        ])->assertConflict();

        $this->assertTrue($chat->fresh()->isWaitingForOwner());
    }

    public function test_a_terminal_whose_request_ran_out_gets_a_conflict(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $continueAddress = route('terminals.chats.continue', $chat->id);
        $secret = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->json('secret');

        $reconnect = [
            'secret' => $secret,
            'version' => 1,
            'token_digest' => DriverRun::hashOf(self::NEW_TOKEN),
        ];

        $this->travel(TerminalChat::CONTINUE_MINUTES + 1)->minutes();

        $this->withExceptionHandling();

        $reconnectAddress = route('terminals.chats.reconnect', $chat->id);

        $this->withToken($key)->postJson($reconnectAddress, $reconnect)->assertConflict();
    }
}

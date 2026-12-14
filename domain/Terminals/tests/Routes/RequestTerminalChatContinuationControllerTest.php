<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(RequestTerminalChatContinuationController::class)]
final class RequestTerminalChatContinuationControllerTest extends EngineTestCase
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

    public function test_a_closed_chat_of_the_folder_waits_for_its_owner_with_the_code_the_terminal_shows(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();

        $continueAddress = route('terminals.chats.continue', $chat->id);
        $response = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->assertOk();

        $requested = $chat->fresh();

        $this->assertSame($response->json('code'), $requested->continue_code->get());
        $this->assertSame(hash('sha256', $response->json('secret')), $requested->continue_secret_digest->get());
        $this->assertSame(route('projects.show', $chat->project_id), $response->json('address'));
        $this->assertSame(1, $response->json('version'));
        $this->assertSame('codex', $response->json('values.program'));
        $this->assertSame('high', $response->json('values.effort'));
    }

    public function test_a_chat_of_another_folder_is_not_found(): void
    {
        $this->folderWithClosedChat();

        $chat = self::closedChat();
        $secondKey = $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $continueAddress = route('terminals.chats.continue', $chat->id);

        $this->withToken($secondKey)->postJson($continueAddress, ['machine' => 'laptop'])->assertNotFound();
    }
}

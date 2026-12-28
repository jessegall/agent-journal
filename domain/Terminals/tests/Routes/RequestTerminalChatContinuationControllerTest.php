<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\RecordUsedCompactWindow\RecordUsedCompactWindowCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\RestartCodeStore;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestTerminalChatContinuationController::class)]
final class RequestTerminalChatContinuationControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use LinksFolders;

    private const string TOKEN = 'a-terminal-token';

    /**
     * The key of a linked folder with a chat started from it, with its permission questions skipped or asked, and closed
     * again.
     */
    private function folderWithClosedChat(string $skip = 'on'): string
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startAndCloseChat($key, self::TOKEN, 'a1b2c3', $skip);

        return $key;
    }

    /**
     * Starts a chat on the linked folder and closes its terminal session.
     */
    private function startAndCloseChat(string $key, string $token, string $startCode, string $skip = 'on'): void
    {
        $chat = [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf($token),
            'start' => $startCode,
            'skip' => $skip,
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();
        $this->withToken($token)->post(route('terminals.end'))->assertNoContent();
    }

    /**
     * The closed chat of the folder.
     */
    private static function closedChat(): TerminalChat
    {
        return TerminalChat::query()->withStartCode('a1b2c3')->firstOrFail();
    }

    public function test_a_chat_is_also_found_by_the_id_of_its_inbox(): void
    {
        $key = $this->folderWithClosedChat();
        $continueAddress = route('terminals.chats.continue', self::closedChat()->inbox_id);

        $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->assertOk();

        $this->assertTrue(self::closedChat()->continue_code->isDefined());
    }

    public function test_a_chat_is_also_found_by_any_run_that_worked_for_it(): void
    {
        $key = $this->folderWithClosedChat();
        $continueAddress = route('terminals.chats.continue', self::closedChat()->driver_run_id);

        $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->assertOk();

        $this->assertTrue(self::closedChat()->continue_code->isDefined());

        $unknownAddress = route('terminals.chats.continue', (string) Str::ulid());

        $this->withExceptionHandling()->withToken($key)
            ->postJson($unknownAddress, ['machine' => 'laptop'])
            ->assertNotFound();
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
        $this->assertSame(route('chats.show', $chat->inbox_id), $response->json('address'));
        $this->assertSame(1, $response->json('version'));
        $this->assertSame($chat->driver_run_id, $response->json('values.previousRun'));
        $this->assertSame('codex', $response->json('values.driver'));
        $this->assertSame('high', $response->json('values.effort'));
        $this->assertSame(new CodexAccountProvider()->skipPermissionsFlag()->get(), $response->json('values.skipFlag'));
    }

    public function test_a_chat_goes_on_with_the_window_chosen_for_its_agent(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $agent = Agent::query()->forActorId($chat->agent_actor_id)->sole();
        $address = route('terminals.chats.continue', $chat->id);

        $this->withToken($key)->postJson($address, ['machine' => 'laptop'])
            ->assertOk()
            ->assertJsonMissingPath('values.compactWindow');

        $this->dispatch(new RecordUsedCompactWindowCommand($agent->id, 0, isChosen: true));

        $this->withToken($key)->postJson($address, ['machine' => 'laptop'])
            ->assertOk()
            ->assertJsonPath('values.compactWindow', '0');

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(compactWindow: 100_000)));

        $this->withToken($key)->postJson($address, ['machine' => 'laptop'])
            ->assertOk()
            ->assertJsonPath('values.compactWindow', '100000');
    }

    public function test_a_chat_started_with_its_permission_questions_goes_on_asking_them(): void
    {
        $key = $this->folderWithClosedChat('off');
        $chat = self::closedChat();

        $continueAddress = route('terminals.chats.continue', $chat->id);
        $response = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->assertOk();

        $this->assertNull($response->json('values.skipFlag'));
    }

    public function test_a_model_changed_while_the_driver_ran_is_used_when_the_chat_goes_on(): void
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
        $this->chooseModelInSettings('gpt-6.1-terra');
        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $continueAddress = route('terminals.chats.continue', self::closedChat()->id);
        $response = $this->withToken($key)->postJson($continueAddress, ['machine' => 'laptop'])->assertOk();

        $this->assertSame('gpt-6.1-terra', $response->json('values.model'));
    }

    public function test_a_chat_of_another_folder_is_not_found(): void
    {
        $this->folderWithClosedChat();

        $chat = self::closedChat();
        $secondKey = $this->linkedFolderKey($this->actor(), '/Users/someone/other');

        $this->withExceptionHandling();

        $continueAddress = route('terminals.chats.continue', $chat->id);

        $this->withToken($secondKey)->postJson($continueAddress, ['machine' => 'laptop'])->assertNotFound();
    }

    public function test_a_terminal_that_starts_again_with_its_code_is_allowed_at_once_and_the_code_works_once(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $address = route('terminals.chats.continue', $chat->id);
        $code = $this->app->make(RestartCodeStore::class)->give($chat->id);

        $payload = ['machine' => 'laptop', 'restart' => $code];

        $this->withExceptionHandling();

        $queries = $this->queriesOn('terminal_restart_codes', function () use ($key, $address, $payload): void {
            $this->withToken($key)->postJson($address, $payload)->assertOk();
            $this->withToken($key)->postJson($address, $payload)->assertForbidden();
        });

        $this->assertCount(2, $queries);
        $this->assertStringStartsWith('delete ', $queries[0]);
        $this->assertSame($queries[0], $queries[1]);
        $this->assertTrue(self::closedChat()->is_continue_allowed);
    }

    public function test_a_wrong_code_and_one_that_ran_out_allow_nothing(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $address = route('terminals.chats.continue', $chat->id);
        $code = $this->app->make(RestartCodeStore::class)->give($chat->id);

        $this->withExceptionHandling();
        $this->withToken($key)->postJson($address, ['machine' => 'laptop', 'restart' => 'wrong'])->assertForbidden();

        $this->travel(TerminalChat::CONTINUE_MINUTES + 1)->minutes();
        $this->withToken($key)->postJson($address, ['machine' => 'laptop', 'restart' => $code])->assertForbidden();

        $this->assertFalse(self::closedChat()->is_continue_allowed);
    }

    public function test_a_code_only_allows_the_chat_it_was_given_for(): void
    {
        $key = $this->folderWithClosedChat();
        $chat = self::closedChat();
        $this->startAndCloseChat($key, 'another-terminal-token', 'd4e5f6');
        $other = TerminalChat::query()->withStartCode('d4e5f6')->firstOrFail();
        $code = $this->app->make(RestartCodeStore::class)->give($chat->id);
        $payload = ['machine' => 'laptop', 'restart' => $code];

        $this->withExceptionHandling();
        $this->withToken($key)->postJson(route('terminals.chats.continue', $other->id), $payload)->assertForbidden();
        $this->withToken($key)->postJson(route('terminals.chats.continue', $chat->id), $payload)->assertOk();
    }

    /**
     * Chooses the model on the settings screen of the running chat.
     */
    private function chooseModelInSettings(string $model): void
    {
        $settings = $this->withToken(self::TOKEN)->getJson('/terminal/menus/v1/settings')->assertOk();

        $list = $this->withToken(self::TOKEN)->postJson('/terminal/menus/v1/settings', [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'model',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withToken(self::TOKEN)->postJson('/terminal/menus/v1/settings', [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => $model,
            'values' => $list->json('values'),
        ])->assertSuccessful();
    }
}

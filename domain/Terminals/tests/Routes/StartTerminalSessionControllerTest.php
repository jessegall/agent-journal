<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonImmutable;
use Domain\Chat\Support\WaitingChatPages;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Http\Controllers\StartTerminalSessionController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartTerminalSessionController::class)]
final class StartTerminalSessionControllerTest extends EngineTestCase
{
    use ConnectsMachines;
    use LinksFolders;
    use SignsInOnMachines;

    private const string TOKEN = 'a-token-the-terminal-keeps-to-itself-00';

    private const array LIST_TOOLS = [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ];

    #[TestWith(['copy', true])]
    #[TestWith(['here', false])]
    public function test_the_chat_keeps_whether_its_agent_works_in_a_copy(string $folder, bool $isInCopy): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
            'folder' => $folder,
        ])->assertOk();

        $this->assertSame($isInCopy, TerminalChat::query()->sole()->is_in_copy);
    }

    #[TestWith(['copy', true])]
    #[TestWith(['here', false])]
    public function test_extra_files_are_given_only_for_a_chosen_copy(string $folder, bool $hasFiles): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $project = Project::query()->sole();
        $data = ChangeProjectCopyData::validateAndCreate(['alsoSend' => ['.env']]);

        $this->dispatch(new ChangeProjectCopyCommand($project->id, $data));

        $response = $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
            'folder' => $folder,
        ])->assertOk();

        if ($hasFiles) {
            $response->assertJsonPath('extraFiles', '.env');
        } else {
            $response->assertJsonMissingPath('extraFiles');
        }
    }

    public function test_a_start_with_the_key_of_a_connected_machine_runs_on_that_machine(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $machine = $this->onlineMachine();

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ], ['Journal-Machine' => $this->machineKey($machine->id)])->assertOk();

        $run = DriverRun::query()->withToken(self::TOKEN)->firstOrFail();

        $this->assertSame($machine->id, $run->execution_host->getOrElse(''));
    }

    public function test_a_chat_that_a_page_waits_for_says_so(): void
    {
        $user = $this->actor();
        $key = $this->linkedFolderKey($user);
        $projectId = Project::query()->sole()->id;
        $until = CarbonImmutable::now()->addMinute();

        $this->app->make(WaitingChatPages::class)->add($user->actorId(), $projectId, $until);

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ])->assertOk()->assertJsonPath('waitingPage', 'yes');
    }

    public function test_a_new_chat_gets_an_agent_and_a_run_its_token_opens(): void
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

        $response = $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();

        $run = DriverRun::query()->withToken(self::TOKEN)->firstOrFail();

        $agent = $this->domain(AgentsApi::class)
            ->findMany(AgentFilters::forActors($run->actor_id))
            ->sole();

        $inboxId = TerminalChat::query()->forRun($run->id)->firstOrFail()->inbox_id;
        $chatAddress = route('chats.show', $inboxId);

        $response->assertExactJson([
            'session' => strtolower($run->id),
            'driverLabel' => 'Codex',
            'deliveryMethod' => DeliveryMethod::Queue->value,
            'chatAddress' => $chatAddress,
        ]);

        $this->get($chatAddress)->assertOk();

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertJsonPath('chatAddress', $chatAddress);

        $this->assertSame([TerminalDriver::class, Model::Luna], [$agent->driver, $agent->model]);

        $this->withToken(self::TOKEN)->postJson('/agent/mcp/v1', self::LIST_TOOLS)->assertOk();

        $this->assertDatabaseHas('terminal_chats', [
            'start_code' => 'a1b2c3',
            'agent_actor_id' => $run->actor_id,
        ]);
    }

    public function test_a_start_sent_again_with_another_token_gets_a_conflict_and_that_token_opens_nothing(): void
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

        $session = $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk()->json('session');

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk()->assertJsonPath('session', $session);

        $this->withExceptionHandling();

        $changed = [
            ...$chat,
            'token_digest' => DriverRun::hashOf('another-token'),
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $changed)->assertConflict();

        $this->assertFalse(DriverRun::query()->withToken('another-token')->exists());
        $this->assertDatabaseCount('driver_runs', 1);
    }

    public function test_a_start_on_an_account_of_the_journal_gives_the_key_to_its_login(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $chat = [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
            'account' => $this->claudeAccount('Work'),
        ];

        $started = $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();
        $login = ['key' => $started->json('loginKey')];

        $this->withToken(self::TOKEN)->post(route('terminals.login'), $login)
            ->assertOk()
            ->assertJsonStructure(['token', 'refusal']);
    }

    public function test_a_start_on_the_login_of_the_machine_gives_no_key(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->claudeAccount('Work');

        $chat = [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
            'account' => 'local',
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk()->assertJsonMissingPath('loginKey');
    }

    public function test_an_account_the_driver_cannot_use_on_the_machine_is_never_given_to_it(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $heldAccountId = $this->codexAccount('Work');

        $chat = [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
            'account' => $heldAccountId,
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();

        $run = DriverRun::query()->withToken(self::TOKEN)->firstOrFail();

        $this->assertDatabaseHas('agents', ['actor_id' => $run->actor_id]);

        $this->assertDatabaseMissing('agents', [
            'actor_id' => $run->actor_id,
            'account_id' => $heldAccountId,
        ]);
    }

    public function test_a_terminal_that_cannot_type_is_never_given_typing_and_its_chat_keeps_that(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $chat = [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ];

        $response = $this->withToken($key)->withHeader('Journal-Typing', 'no')->postJson('/terminal/sessions', $chat);

        $response->assertOk()->assertJson(['deliveryMethod' => DeliveryMethod::BackgroundHook->value]);

        $this->assertDatabaseHas('terminal_chats', [
            'start_code' => 'a1b2c3',
            'can_type' => false,
        ]);
    }

    public function test_a_terminal_that_can_type_is_given_the_drivers_first_way(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $chat = [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ];

        $response = $this->withToken($key)->withHeader('Journal-Typing', 'yes')->postJson('/terminal/sessions', $chat);

        $response->assertOk()->assertJson(['deliveryMethod' => DeliveryMethod::BackgroundHook->value]);
    }

    public function test_a_key_no_folder_holds_starts_nothing(): void
    {
        $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $chat = [
            'command' => 'claude',
            'name' => 'Ada',
            'model' => 'opus',
            'effort' => 'high',
            'token_digest' => str_repeat('a', 64),
            'start' => 'a1b2c4',
        ];

        $this->withToken(str_repeat('0', 64))->postJson('/terminal/sessions', $chat)->assertUnauthorized();

        $this->assertSame(0, DriverRun::query()->count());
    }
}

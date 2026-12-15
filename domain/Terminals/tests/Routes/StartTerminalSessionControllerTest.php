<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Enums\WakeWay;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Terminals\Http\Controllers\StartTerminalSessionController;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(StartTerminalSessionController::class)]
final class StartTerminalSessionControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string TOKEN = 'a-token-the-terminal-keeps-to-itself-00';

    private const array LIST_TOOLS = [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ];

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
        $agent = $this->domain(AgentsApi::class)->forActor($this->domain(ActorsApi::class)->findOrFail($run->actor_id))->get();

        $response->assertExactJson([
            'session' => strtolower($run->id),
            'programLabel' => 'Codex',
            'wakeWay' => WakeWay::Queue->value,
        ]);

        $this->assertSame(['Grace', TerminalDriver::class, Model::Luna], [$agent->name, $agent->driver, $agent->model]);

        $this->withToken(self::TOKEN)->postJson('/agent/mcp/v1', self::LIST_TOOLS)->assertOk();
        $this->assertDatabaseHas('terminal_chats', ['start_code' => 'a1b2c3', 'agent_actor_id' => $run->actor_id]);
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

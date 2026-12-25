<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Middleware\ActAsDriverRun;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ActAsDriverRun::class)]
final class ActAsDriverRunTest extends EngineTestCase
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    private const array LIST_TOOLS = [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ];

    public function test_a_run_s_token_reaches_the_journal_s_tools(): void
    {
        $this->dispatch(new CreateDriverRunCommand($this->actor()->actorId(), '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->withToken(self::TOKEN)->postJson('/agent/mcp/v1', self::LIST_TOOLS)
            ->assertOk()
            ->assertJsonPath('result.tools.0.name', is_string(?));
    }

    public function test_each_address_of_a_driver_takes_only_the_token_of_an_open_run(): void
    {
        $this->withExceptionHandling();

        $run = $this->dispatch(new CreateDriverRunCommand($this->actor()->actorId(), '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $bodies = [
            '/agent/mcp/v1' => self::LIST_TOOLS,
            '/hooks/claude' => ['hook_event_name' => 'SessionStart'],
            '/file-changes' => ['changes' => []],
        ];

        foreach ($bodies as $address => $body) {
            $this->postJson($address, $body)->assertUnauthorized();
            $this->postJson($address, $body, ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
            $this->postJson($address, $body, ['Authorization' => 'Bearer '.self::TOKEN])->assertSuccessful();
        }

        $this->dispatch(new EndDriverRunCommand($run->id));

        foreach ($bodies as $address => $body) {
            $this->postJson($address, $body, ['Authorization' => 'Bearer '.self::TOKEN])->assertUnauthorized();
        }
    }

    public function test_a_run_is_refused_at_the_address_of_another_driver(): void
    {
        $this->withExceptionHandling();
        $this->dispatch(new CreateDriverRunCommand($this->actor()->actorId(), '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->withToken(self::TOKEN)->postJson('/hooks/codex', ['hook_event_name' => 'SessionStart'])->assertUnauthorized();
    }

    public function test_the_shell_of_an_older_codex_image_finds_no_line_and_runs_its_command_as_it_is(): void
    {
        $this->withExceptionHandling();

        $this->withToken(self::TOKEN)->postJson('/shell-lines', ['command' => 'ls'])->assertClientError();
    }
}

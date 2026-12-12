<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\ActAsDriverRun;
use PhpOption\None;

#[Tests(ActAsDriverRun::class)]
final class ActAsDriverRunTest extends EngineTestCase
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    private const array LIST_TOOLS = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

    public function test_a_run_s_token_reaches_the_journal_s_tools(): void
    {
        $this->dispatch(new CreateDriverRunCommand($this->actor()->getKey(), 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->withToken(self::TOKEN)->postJson('/agent/mcp/v1', self::LIST_TOOLS)
            ->assertOk()
            ->assertJsonPath('result.tools.0.name', fn (mixed $name): bool => is_string($name));
    }

    public function test_a_request_without_a_run_s_token_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken('not-a-run-token')->postJson('/agent/mcp/v1', self::LIST_TOOLS)->assertUnauthorized();
    }
}

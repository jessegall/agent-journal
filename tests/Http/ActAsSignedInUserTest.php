<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\ActAsSignedInUser;
use Domain\Tasks\Models\Task;

#[EngineTest(ActAsSignedInUser::class)]
final class ActAsSignedInUserTest extends EngineTestCase
{
    /**
     * The address.
     */
    private const string ADDRESS = '/mcp';

    /**
     * The title.
     */
    private const string TITLE = 'Fix the socket';

    public function test_without_a_sign_in_no_tool_is_listed_or_run(): void
    {
        $this->withExceptionHandling();

        $this->postJson(self::ADDRESS, self::requestOf('tools/list', []))->assertUnauthorized();
        $this->postJson(self::ADDRESS, self::callOf('search', ['words' => 'socket']))->assertUnauthorized();
        $this->postJson(self::ADDRESS, self::callOf('settings_reset', ['key' => 'presence.offline_after_minutes']))->assertUnauthorized();
    }

    public function test_a_signed_in_user_runs_a_tool(): void
    {
        $this->actor();

        $this->postJson(self::ADDRESS, self::callOf('tasks_create', [
            'title' => self::TITLE,
            'brief' => 'It drops.',
        ]))->assertOk();

        $this->assertSame(self::TITLE, Task::query()->sole()->title);
    }

    /**
     * A call of the tool with the arguments.
     *
     * @param  string  $tool
     * @param  array<string, string>  $arguments
     * @return array<string, mixed>
     */
    private static function callOf(string $tool, array $arguments): array
    {
        return self::requestOf('tools/call', [
            'name' => $tool,
            'arguments' => $arguments,
        ]);
    }

    /**
     * A request of the protocol.
     *
     * @param  string  $method
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private static function requestOf(string $method, array $parameters): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => $method,
            'params' => (object) $parameters,
        ];
    }
}

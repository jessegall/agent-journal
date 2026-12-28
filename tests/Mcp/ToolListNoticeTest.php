<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Mcp\ToolListNotice;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Illuminate\Support\Facades\Cache;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolListNotice::class)]
final class ToolListNoticeTest extends EngineTestCase
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    private const string NOTICE = 'list_changed';

    public function test_a_session_is_told_once_that_the_tools_changed_since_it_read_their_list(): void
    {
        $run = $this->startRun();

        $this->assertStringNotContainsString(self::NOTICE, $this->callTool());

        $this->ask('tools/list');

        $this->assertStringNotContainsString(self::NOTICE, $this->callTool());

        Cache::put("mcp-tools-read:{$run->id}", 'the list of an earlier version');

        $told = $this->callTool();

        $this->assertStringContainsString(self::NOTICE, $told);
        $this->assertStringContainsString('"result"', $told);
        $this->assertStringNotContainsString(self::NOTICE, $this->callTool());
    }

    public function test_an_agent_gets_all_its_tools_in_one_request(): void
    {
        $this->startRun();

        $list = json_decode($this->ask('tools/list'), true, flags: JSON_THROW_ON_ERROR)['result'];

        $this->assertArrayNotHasKey('nextCursor', $list);
        $this->assertGreaterThan(100, count($list['tools']));
    }

    public function test_a_call_builds_no_tool_a_second_time_for_the_notice(): void
    {
        $this->startRun();
        $this->ask('tools/list');

        $built = [];

        $this->app->resolving(Tool::class, static function (Tool $tool) use (&$built): void {
            $built[] = $tool::class;
        });

        $this->callTool();

        $this->assertContains(ReadOverviewTool::class, $built);
        $this->assertSame(array_unique($built), $built);
    }

    /**
     * A run whose token the calls carry.
     */
    private function startRun(): DriverRunResource
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }

    /**
     * Calls a tool as the run.
     */
    private function callTool(): string
    {
        return $this->ask('tools/call', ['name' => 'overview_read', 'arguments' => []]);
    }

    /**
     * Sends the request as the run and gives the whole answer, whether it came as a stream or not.
     *
     * @param  string  $method
     * @param  array<string, mixed>  $params
     * @return string
     */
    private function ask(string $method, array $params = []): string
    {
        $response = $this->withToken(self::TOKEN)
            ->postJson('/agent/mcp/v1', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params])
            ->assertOk();

        if ($response->baseResponse instanceof StreamedResponse) {
            return $response->streamedContent();
        }

        return $response->content();
    }
}

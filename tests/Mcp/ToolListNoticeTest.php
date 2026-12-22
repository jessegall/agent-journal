<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\ToolListNotice;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ToolListNotice::class)]
final class ToolListNoticeTest extends EngineTestCase
{
    /**
     * The token.
     */
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    /**
     * The notice.
     */
    private const string NOTICE = 'list_changed';

    public function test_a_session_is_told_once_that_the_tools_changed_since_it_read_their_list(): void
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        $this->assertStringNotContainsString(self::NOTICE, $this->callTool());

        $this->ask('tools/list');

        $this->assertStringNotContainsString(self::NOTICE, $this->callTool());

        Cache::put("mcp-tools-read:{$run->id}", 'the list of an earlier version');

        $told = $this->callTool();

        $this->assertStringContainsString(self::NOTICE, $told);
        $this->assertStringContainsString('"result"', $told);
        $this->assertStringNotContainsString(self::NOTICE, $this->callTool());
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

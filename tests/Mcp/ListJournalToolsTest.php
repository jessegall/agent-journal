<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\ListJournalTools;
use App\Mcp\ToolIndex;
use Laravel\Mcp\Server\Tool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Tests the list of tools an agent reads at its start, which costs little however many agents start.
 */
#[TestSubject(ListJournalTools::class)]
final class ListJournalToolsTest extends EngineTestCase
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_each_tool_is_listed_as_it_describes_itself(): void
    {
        $this->startRun();

        $listed = array_column($this->listedTools(), null, 'name');

        foreach ($this->app->make(ToolIndex::class)->classes() as $class) {
            $tool = $this->app->make($class);

            if (method_exists($class, 'shouldRegister')) {
                $this->assertArrayNotHasKey($tool->name(), $listed);

                continue;
            }

            $described = json_decode(json_encode($tool->toArray(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);

            $this->assertSame($described, $listed[$tool->name()]);
        }
    }

    public function test_the_server_names_tools_alone_so_no_driver_asks_for_more(): void
    {
        $this->startRun();

        $server = $this->ask('server/discover');

        $this->assertSame(['tools' => ['listChanged' => true]], $server['capabilities']);
    }

    public function test_an_agent_reads_at_its_start_what_the_tools_are_about(): void
    {
        $this->startRun();

        $text = $this->ask('server/discover')['instructions'];
        $firstLine = strtok($text, "\n");

        // Codex shows no more of it, and Claude Code cuts a text of over four thousand off.
        $this->assertLessThanOrEqual(250, strlen($firstLine));
        $this->assertLessThanOrEqual(1500, strlen($text));

        foreach (['tasks', 'documents', 'messages', 'processes'] as $subject) {
            $this->assertStringContainsString($subject, $firstLine);
        }
    }

    public function test_a_second_agent_that_starts_has_no_tool_built_again(): void
    {
        $this->startRun();

        $first = $this->listedTools();
        $built = [];

        $this->app->resolving(Tool::class, static function (Tool $tool) use (&$built): void {
            $built[] = $tool::class;
        });

        $this->assertSame($first, $this->listedTools());

        // Whether an agent gets one of these depends on where it works, which is looked up each time.
        $asked = array_filter(array_unique($built), static fn (string $class): bool => ! method_exists($class, 'shouldRegister'));

        $this->assertSame([], array_values($asked));
    }

    /**
     * The tools as the run reads them.
     *
     * @return list<array<string, mixed>>
     */
    private function listedTools(): array
    {
        return $this->ask('tools/list')['tools'];
    }

    /**
     * What the server answers the run.
     *
     * @return array<string, mixed>
     */
    private function ask(string $method): array
    {
        return $this->withToken(self::TOKEN)
            ->postJson('/agent/mcp/v1', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => []])
            ->assertOk()
            ->json('result');
    }

    /**
     * A run whose token the calls carry.
     */
    private function startRun(): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }
}

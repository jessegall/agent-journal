<?php

declare(strict_types=1);

namespace Tests\Support\Entries;

use App\Agents\Commands\RecordToolCall\RecordToolCallCommand;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\McpCatalogue;
use App\Mcp\Tools\JournalTool;
use App\Support\Reflection\Reflector;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Bus\ExpectedCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\Wire\ScenarioWire;
use Tests\TestCase;

/**
 * The entry test of one MCP tool, named by #[TestsMcpTool]: the arranged call answers no error, a write tool sends
 * exactly the commands it declares with #[Dispatches] through every middleware, and a read tool sends nothing. An
 * unsigned frame and a profile that does not see the tool are refused.
 */
abstract class McpToolEntryTestCase extends TestCase
{
    use CommitsHookRecords;

    /**
     * None by name: the commands of the test commit, as a repeatable read one must, and what the test wrote is emptied
     * when it ends.
     */
    protected const array TABLES = [];

    private const string MCP_ADDRESS = '/agent/mcp/v1';

    abstract protected function arrange(TestJournal $journal): ToolCall;

    public function test_the_tool_replies_and_dispatches_what_it_declares(): void
    {
        $call = $this->arrange($this->journal);
        $this->journal->heartbeatOf($call->start)->recordCommands()->recorderReplies($call->replies);

        $tool = $this->toolName();

        if (getenv('JOURNAL_SCENARIO_WIRE') === '1') {
            $wire = new ScenarioWire($this->journal, $call->start);
            $arguments = json_encode((object) $call->arguments, JSON_THROW_ON_ERROR);
            $result = json_decode($wire->run(['--tool', $tool, $arguments]), true, flags: JSON_THROW_ON_ERROR)['result'];
        } else {
            $response = $this->journal->mcpTool($call->start, $tool, $call->arguments);
            $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
            $result = $response->json('result');
        }

        $this->assertIsArray($result);
        $this->assertFalse($result['isError'], json_encode($result, JSON_THROW_ON_ERROR));

        $this->journal->assertDispatchedOnlyDeclared(DeclaredCommandReader::ofTool($this->tool()), $this->tool())
            ->assertDispatchedExactly([...$call->expected, $this->loggedCall($call)]);
        $this->assertNotSame('', (string) $result['content'][0]['text'], 'The tool answered no text.');
    }

    public function test_an_unsigned_frame_and_a_profile_without_the_tool_are_refused(): void
    {
        $call = $this->arrange($this->journal);
        $profile = $this->hiddenProfile();
        $hidden = $profile === null ? null : $this->journal->signedStart('Profile without the tool', $profile->value);
        $this->journal->heartbeatOf($call->start);

        if ($hidden !== null) {
            $this->journal->heartbeatOf($hidden);
        }

        $this->journal->recordCommands()->recorderReplies($call->replies);

        $this->postJson(self::MCP_ADDRESS, $this->frame($call->arguments))->assertUnauthorized();
        $this->journal->assertNothingDispatched();

        if ($hidden === null) {
            $this->markTestSkipped("Every profile sees {$this->toolName()}.");
        }

        $reply = $this->journal->mcpTool($hidden, $this->toolName(), $call->arguments);

        $condition = $reply->json('error') !== null || $reply->json('result.isError') === true;
        $this->assertTrue(
            $condition,
            "{$this->toolName()} answered a start of {$profile->value}, which does not see it.",
        );
        $this->journal->assertNothingDispatched();
    }

    /**
     * The command that keeps the call in the agent's tool call log, sent last by every tool call.
     */
    private function loggedCall(ToolCall $call): ExpectedCommand
    {
        $start = $call->start instanceof TestStart ? $call->start : $this->journal->testStartCalled($call->start);

        return ExpectedCommand::of(RecordToolCallCommand::class, ['agentId' => $start->agent->id]);
    }

    /**
     * @return class-string<JournalTool>
     */
    private function tool(): string
    {
        return Reflector::of($this)->attribute(TestsMcpTool::class)->tool;
    }

    /**
     * The first profile that does not see the tool, whose start the tool must refuse.
     */
    private function hiddenProfile(): DiscoveryProfile|null
    {
        $tool = Reflector::of($this->tool())->newInstanceWithoutConstructor();

        return array_find(DiscoveryProfile::cases(), fn (DiscoveryProfile $profile) => ! $this->sees($profile, $tool));
    }

    private function toolName(): string
    {
        return $this->app->make(McpCatalogue::class)->toolName($this->tool());
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function frame(array $arguments): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => $this->toolName(),
                'arguments' => (object) $arguments,
            ],
        ];
    }

    private function sees(DiscoveryProfile $profile, JournalTool $tool): bool
    {
        $classes = $profile->toolClasses() ?? [JournalTool::class];

        return array_any($classes, fn (string $class) => Reflector::of($class)->isInstance($tool));
    }
}

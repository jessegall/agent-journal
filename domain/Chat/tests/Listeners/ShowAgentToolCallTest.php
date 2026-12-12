<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Listeners\ShowAgentToolCall;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Facades\Event;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Tests(ShowAgentToolCall::class)]
final class ShowAgentToolCallTest extends EngineTestCase
{
    use SeedsToolCalls;

    private const string CHAT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_requested_tool_reaches_every_user_with_its_path_as_read_in_the_working_folder(): void
    {
        $runId = $this->startChatRun($this->actor(), self::CHAT);
        Event::fake([ChatAgentActivityShown::class]);

        $this->requestTool($runId, 'Read', Agent::WORKING_FOLDER.'/src/A.php', None::create());

        Event::assertDispatched(ChatAgentActivityShown::class, fn (ChatAgentActivityShown $shown) => $shown->recent[0]->key === 'toolu_1'
            && $shown->recent[0]->program === 'Read'
            && $shown->recent[0]->arguments->get() === 'src/A.php');
    }

    public function test_a_journal_tool_shows_its_name_without_the_prefix(): void
    {
        $actor = $this->actor();
        $runId = $this->startChatRun($actor, self::CHAT);

        $this->requestTool($runId, 'mcp__journal__tasks_create', null, None::create());

        $shown = $this->recentOf($actor)[0];
        $this->assertSame('tasks_create', $shown->program);
        $this->assertTrue($shown->arguments->isEmpty());
    }

    public function test_a_shell_call_shows_through_its_commands_only(): void
    {
        $actor = $this->actor();
        $runId = $this->startChatRun($actor, self::CHAT);

        $this->requestTool($runId, 'Bash', 'ls', new Some(ShellCall::requested('toolu_1', 'ls')));

        $this->assertSame([], $this->recentOf($actor));
    }

    public function test_a_new_turn_starts_with_nothing_shown(): void
    {
        $actor = $this->actor();
        $runId = $this->startChatRun($actor, self::CHAT);
        $this->requestTool($runId, 'Read', 'src/A.php', None::create());

        $this->startChatRun($actor, self::CHAT, 'next');

        $this->assertSame([], $this->recentOf($actor));
    }

    /**
     * @param  Option<ShellCall>  $shell
     */
    private function requestTool(string $runId, string $tool, string|null $detail, Option $shell): void
    {
        $call = new HookCall('PreToolUse', $tool, $shell, ['tool_use_id' => 'toolu_1'], ToolType::Other, Option::fromValue($detail));

        $this->dispatch(new RecordHookCallCommand($runId, $call));
    }

    /**
     * @return list<ChatAgentActivityData>
     */
    private function recentOf(Actor $actor): array
    {
        return $this->app->make(AgentActivityFeed::class)->recentOf($actor->getKey());
    }
}

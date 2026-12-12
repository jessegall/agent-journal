<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\States\ShellLineRootState;
use PhpOption\None;
use PhpOption\Some;

#[Tests(ShellLineRootState::class)]
final class ShellLineRootStateTest extends EngineTestCase
{
    private const string SAMPLE_WRAPPED_PIPELINE = '/^cd src && journal-segment (\w+) npm test \| journal-segment (\w+) tee log\.txt$/';

    private const string SAMPLE_NPM_CI = 'npm ci';

    private const string SAMPLE_NPM_TEST = 'npm test';

    public function test_a_requested_shell_line_runs_each_segment_inside_the_wrapper(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create()->id;

        $reply = $this->shellRequestOf($actorId, 'toolu_1', 'cd src && npm test | tee log.txt');

        $this->assertMatchesRegularExpression(
            self::SAMPLE_WRAPPED_PIPELINE,
            $reply->shellCommand->get(),
        );
    }

    public function test_the_wrapped_segments_are_kept_for_the_actor_in_line_order(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create()->id;

        $reply = $this->shellRequestOf($actorId, 'toolu_2', 'npm ci && npm test');

        $segments = $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_2');
        $this->assertSame([self::SAMPLE_NPM_CI, self::SAMPLE_NPM_TEST], array_map(fn ($segment) => $segment->text, $segments));
        $this->assertStringContainsString($segments[1]->id, $reply->shellCommand->get());
        $this->assertSame($actorId, $this->app->make(ShellSegmentCache::class)->actorOf($segments[0]->id)->get());
    }

    public function test_a_line_with_nothing_to_wrap_is_left_as_requested(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create()->id;

        $reply = $this->shellRequestOf($actorId, 'toolu_3', 'cd src');

        $this->assertTrue($reply->shellCommand->isEmpty());
        $this->assertSame([], $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_3'));
    }

    public function test_a_tool_that_is_not_the_shell_is_left_as_requested(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create()->id;
        $call = new HookCall('PreToolUse', 'Read', None::create(), [], ToolType::Read, None::create());

        $reply = $this->dispatch(new ListenHookCommand($actorId, $call));

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    /**
     * The answer to the actor's program asking to run a shell line.
     */
    private function shellRequestOf(string $actorId, string $toolCallId, string $command): HookResponse
    {
        $shell = new ShellCall($toolCallId, $command, '');
        $call = new HookCall('PreToolUse', 'Bash', new Some($shell), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}

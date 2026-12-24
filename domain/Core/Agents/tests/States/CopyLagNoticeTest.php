<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * What the parent of an agent gets when files changed both in the agent's copy and on the branch it was made from.
 */
#[Tests(AgentsRootState::class)]
final class CopyLagNoticeTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_parent_gets_one_notice_for_each_file_both_sides_changed(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $child] = $this->assignedFamily();

        $this->startTurn($child->actorId(), 'a1', 1, []);
        $this->assertSame([], $this->noticesOf($parent->actorId()));

        $this->startTurn($child->actorId(), 'b2', 2, ['lamp.php']);
        $this->startTurn($child->actorId(), 'c3', 3, ['lamp.php']);

        $notices = $this->noticesOf($parent->actorId());

        $this->assertCount(1, $notices);
        $this->assertStringContainsString("The copy of {$child->name} misses 2 commits of main", $notices[0]);
        $this->assertStringContainsString('lamp.php', $notices[0]);
    }

    /**
     * Starts a turn of the agent in a copy that misses the commits, with the files both sides changed.
     *
     * @param  string  $actorId
     * @param  string  $commit
     * @param  int  $commits
     * @param  list<string>  $files
     */
    private function startTurn(string $actorId, string $commit, int $commits, array $files): void
    {
        $lag = [
            'base' => 'main',
            'commit' => $commit,
            'commits' => $commits,
            'files' => $files,
        ];

        $call = new HookCall(
            'UserPromptSubmit',
            ['journal_lag' => $lag],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * The notices the actor holds.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function noticesOf(string $actorId): array
    {
        $frames = ActorFrame::query()
            ->where('actor_id', $actorId)
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class));

        return collect($frames->get())
            ->flatMap(static fn (ActorFrame $frame): array => $frame->data['heldNotices'] ?? [])
            ->pluck('text')
            ->values()
            ->all();
    }
}

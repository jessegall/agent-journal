<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Support\CopyLagPrompt;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What the parent of an agent gets when files changed both in the agent's copy and on the branch it was made from.
 */
#[TestSubject(CopyLagPrompt::class)]
final class CopyLagPromptTest extends EngineTestCase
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

        $line = trans_choice('agents.prompts.started_agent_copy_behind', 2, [
            'names' => $child->name,
            'base' => 'main',
            'files' => 'lamp.php',
        ]);

        $this->assertStringContainsString($line, $notices[0]);
    }

    public function test_one_notice_names_every_subagent_whose_copy_shares_a_file(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $first] = $this->assignedFamily();
        $second = $this->childOf($parent);
        $third = $this->childOf($parent);

        foreach ([$first, $second, $third] as $child) {
            $this->startTurn($child->actorId(), 'a1', 1, []);
            $this->startTurn($child->actorId(), 'b2', 2, ['lamp.php']);
        }

        $notices = $this->noticesOf($parent->actorId());

        $this->assertCount(1, $notices);
        $this->assertStringStartsWith('The copies of ', $notices[0]);

        foreach ([$first, $second, $third] as $child) {
            $this->assertStringContainsString($child->name, $notices[0]);
        }
    }

    public function test_a_copy_without_a_shared_file_gives_its_parent_no_notice(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $child] = $this->assignedFamily();

        $this->startTurn($child->actorId(), 'a1', 1, []);
        $this->startTurn($child->actorId(), 'b2', 2, []);

        $this->assertSame([], $this->noticesOf($parent->actorId()));
    }

    public function test_the_notice_names_five_files_and_how_many_more(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $child] = $this->assignedFamily();
        $files = ['a.php', 'b.php', 'c.php', 'd.php', 'e.php', 'f.php', 'g.php'];

        $this->startTurn($child->actorId(), 'a1', 1, []);
        $this->startTurn($child->actorId(), 'b2', 2, $files);

        $notices = $this->noticesOf($parent->actorId());

        $this->assertStringContainsString('a.php, b.php, c.php, d.php, e.php and 2 more', $notices[0]);
        $this->assertStringNotContainsString('f.php', $notices[0]);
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

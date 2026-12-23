<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\HookProtocol;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDelegation;

#[Tests(HookProtocol::class)]
final class NativeDelegationTest extends EngineTestCase
{
    /**
     * What Codex sends about the turn beside a request.
     */
    private const string TURN_META = 'x-codex-turn-metadata';

    #[TestWith(['siblings and nested children', 4])]
    #[TestWith(['follow-up, message, wait, interrupt and list', 1])]
    public function test_every_request_leads_to_the_thread_that_made_it(string $run, int $count): void
    {
        $recording = RecordedDelegation::named('codex', $run);

        $threads = array_map(static function (array $meta): string {
            $turn = $meta[self::TURN_META];

            return $turn['thread_id'] === $turn['session_id'] ? '' : $turn['thread_id'];
        }, $recording->requestMetas());

        $this->assertCount($count, $threads);
        $this->assertSame($threads, $recording->callersOfRequests(new HookProtocol()));
    }

    #[TestWith(['siblings and nested children'])]
    #[TestWith(['app server'])]
    public function test_a_child_names_the_thread_of_its_giver_and_a_nested_one_names_the_child_above_it(string $run): void
    {
        $givers = [];

        foreach (RecordedDelegation::named('codex', $run)->requestMetas() as $meta) {
            $turn = $meta[self::TURN_META];
            $givers[$turn['thread_id']] = $turn['parent_thread_id'] ?? '';
        }

        $root = array_search('', $givers, true);
        $children = array_keys($givers, $root, true);
        $nested = array_diff(array_keys($givers), $children, [$root]);

        $this->assertCount(2, $children);
        $this->assertCount(1, $nested);
        $this->assertContains($givers[array_first($nested)], $children);
    }

    public function test_a_refused_launch_starts_no_child(): void
    {
        $recording = RecordedDelegation::named('codex', 'refused launch');

        $this->assertCount(1, $recording->hooks('PreToolUse', 'collaborationspawn_agent'));
        $this->assertSame([], $recording->hooks('SubagentStart'));
        $this->assertSame([], $recording->launches());
    }

    public function test_a_follow_up_goes_on_in_a_new_turn_of_the_same_child_without_a_second_start_or_prompt(): void
    {
        $recording = RecordedDelegation::named('codex', 'follow-up, message, wait, interrupt and list');
        $stops = $recording->hooks('SubagentStop');

        $this->assertCount(1, $recording->hooks('SubagentStart'));
        $this->assertCount(1, $recording->hooks('UserPromptSubmit'));
        $this->assertCount(1, array_unique(array_column($stops, 'agent_id')));
        $this->assertCount(2, array_unique(array_column($stops, 'turn_id')));
    }
}

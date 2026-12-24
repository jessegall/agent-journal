<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\None;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[CommandTest(ObserveNativeSubagentCommand::class)]
final class ObserveNativeSubagentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    /**
     * @return array<string, array{string}>
     */
    public static function drivers(): array
    {
        return [
            'Claude Code' => ['claude'],
            'Codex' => ['codex'],
        ];
    }

    #[DataProvider('drivers')]
    public function test_a_reported_start_makes_one_native_child_of_the_host_and_its_stop_finishes_it(
        string $driver,
    ): void {
        $host = $this->hostOn($driver);
        $runId = $this->runOf($host->actorId, $driver, None::create());

        $this->play($runId, $driver, 'subagent launch');
        $this->play($runId, $driver, 'subagent start');
        $this->play($runId, $driver, 'subagent stop');

        $this->assertDatabaseHas('agents', [
            'parent_id' => $host->id,
            'owner_actor_id' => $this->current()->actor()->actorId(),
            'subagent_type' => SubagentType::Native->value,
            'origin_subject' => InboxSubject::of('7'),
            'driver' => "{$driver}.native",
        ]);

        $this->assertDatabaseCount('agents', 2);

        $this->assertDatabaseHas('native_occurrences', [
            'host_actor_id' => $host->actorId,
            'status' => NativeStatus::Finished->value,
        ]);
    }

    #[DataProvider('drivers')]
    public function test_a_repeated_start_keeps_one_child(string $driver): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, $driver, None::create());

        $this->play($runId, $driver, 'subagent start');
        $this->play($runId, $driver, 'subagent start');

        $this->assertDatabaseCount('agents', 2);
        $this->assertDatabaseCount('native_occurrences', 1);
    }

    #[DataProvider('drivers')]
    public function test_two_children_at_once_each_end_by_their_own_stop(string $driver): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, $driver, None::create());

        $this->play($runId, $driver, 'subagent start', 'reviewer-one');
        $this->play($runId, $driver, 'subagent start', 'reviewer-two');
        $this->play($runId, $driver, 'subagent stop', 'reviewer-two');

        $this->assertDatabaseCount('agents', 3);

        $this->assertDatabaseHas('native_occurrences', [
            'occurrence' => 'reviewer-one',
            'status' => NativeStatus::Running->value,
        ]);

        $this->assertDatabaseHas('native_occurrences', [
            'occurrence' => 'reviewer-two',
            'status' => NativeStatus::Finished->value,
        ]);
    }

    public function test_a_stop_without_a_start_makes_no_child(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude', None::create());

        $this->play($runId, 'claude', 'subagent stop');

        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('native_occurrences', 0);
    }

    public function test_a_run_that_ends_first_leaves_its_running_child_interrupted_and_a_finished_one_alone(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'codex', None::create());

        $this->play($runId, 'codex', 'subagent start', 'finished');
        $this->play($runId, 'codex', 'subagent stop', 'finished');
        $this->play($runId, 'codex', 'subagent start', 'running');

        $this->dispatch(new ObserveNativeSubagentCommand($runId));

        $this->assertDatabaseHas('native_occurrences', [
            'occurrence' => 'finished',
            'status' => NativeStatus::Finished->value,
        ]);

        $this->assertDatabaseHas('native_occurrences', [
            'occurrence' => 'running',
            'status' => NativeStatus::Interrupted->value,
        ]);
    }

    #[TimeLimit(seconds: 10, reason: 'It starts 51 subagents, each through a real hook call.')]
    public function test_a_run_with_many_running_children_leaves_none_of_them_running(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'codex');

        foreach (range(1, 51) as $number) {
            $this->play($runId, 'codex', 'subagent start', "reviewer-{$number}");
        }

        $this->dispatch(new ObserveNativeSubagentCommand($runId));

        $this->assertDatabaseCount('native_occurrences', 51);
        $this->assertDatabaseMissing('native_occurrences', ['status' => NativeStatus::Running->value]);
    }

    public function test_a_late_start_of_a_deleted_child_starts_no_new_one(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude');
        $child = $this->startedChildOf($host, $runId);

        $this->play($runId, 'claude', 'subagent stop');
        $this->dispatch(new DeleteAgentCommand($child->id, DeleteAgentData::new()));
        $this->play($runId, 'claude', 'subagent start');

        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('native_occurrences', 1);
    }

    public function test_a_new_start_in_the_same_session_brings_the_finished_child_back(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude', None::create());

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent stop');

        $calledBackAt = CarbonImmutable::now()->addHours(5)->startOfSecond();
        $this->travelTo($calledBackAt);

        $this->play($runId, 'claude', 'subagent start');

        $this->assertDatabaseCount('agents', 2);

        $this->assertDatabaseHas('native_occurrences', [
            'host_actor_id' => $host->actorId,
            'status' => NativeStatus::Running->value,
            'started_at' => $calledBackAt->toDateTimeString(),
        ]);
    }
}

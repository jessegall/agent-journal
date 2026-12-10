<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Access\Dtos\FrameGrant;
use App\Agents\Commands\SaveFrameTimes\SaveFrameTimesCommand;
use App\Agents\Dtos\FrameSettlement;
use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\CommandBus;
use App\Records\Commands\PruneModels\PruneModelsCommand;
use App\States\Data\StackTarget;
use App\States\Engine\Engine\EngineAccess;
use App\States\Engine\Exceptions\EngineAccessRefused;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Engine\RunsEnginePasses;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The engine settles the timing checkpoints of a batch of frames in one statement, moves them on the next settlement,
 * only under a grant that covers their stacks, and loses them with their pruned stack.
 */
#[TestsCommand(SaveFrameTimesCommand::class)]
final class SaveFrameTimesTest extends TestCase
{
    use CommitsHookRecords;
    use RunsEnginePasses;

    private const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'engine_diagnostics',
        'engine_frame_times',
    ];

    private StackTarget $target;

    private AgentStackRecord $stack;

    protected function setUp(): void
    {
        parent::setUp();

        $session = $this->journal->idleAgent('Test agent')
            ->startSession('Test agent', 'Test agent')
            ->sessionCalled('Test agent');
        $this->target = new StackTarget($session->agent_id, $session->id);
        $this->stack = AgentStackRecord::query()->authorizedFor($this->target)->sole();
    }

    public function test_three_frames_settle_in_one_statement_and_a_second_settlement_moves_them(): void
    {
        $writes = 0;
        DB::listen(function (QueryExecuted $query) use (&$writes): void {
            $writes += str_starts_with($query->sql, 'insert into "engine_frame_times"') ? 1 : 0;
        });

        $this->settleUnderTiming(CarbonImmutable::parse('2026-11-18 12:00:00.250000'));
        $this->assertSame(1, $writes);
        $this->settleUnderTiming(CarbonImmutable::parse('2026-11-18 12:00:01.500000'));

        $this->assertSame(2, $writes);
        $this->assertEquals(
            array_fill_keys(['frame-1', 'frame-2', 'frame-3'], CarbonImmutable::parse('2026-11-18 12:00:01.500000')),
            $this->settledAt(['frame-1', 'frame-2', 'frame-3']),
        );
    }

    public function test_a_frame_grant_settles_its_stack_only_and_no_grant_settles_nothing(): void
    {
        $settlements = $this->settlements(CarbonImmutable::parse('2026-11-18 12:00:00'));

        $this->pass(function () use ($settlements): void {
            $this->app->make(EngineAccess::class)->withinGrant(
                new FrameGrant($this->target, 'frame-1'),
                fn () => $this->app->make(CommandBus::class)->run(new SaveFrameTimesCommand($settlements)),
            );
        });
        $this->assertCount(3, $this->settledAt(['frame-1', 'frame-2', 'frame-3']));

        $this->assertThrows(fn () => $this->pass(fn () => $this->app->make(
            CommandBus::class,
        )->run(new SaveFrameTimesCommand([
            FrameSettlement::at(
                new StackTarget($this->target->agentId, 'another-session'),
                $this->stack->id,
                'frame-4',
                CarbonImmutable::now(),
            ),
        ]))), EngineAccessRefused::class);
        $this->assertSame([], $this->settledAt(['frame-4']));
    }

    public function test_pruning_a_closed_stack_removes_its_checkpoints(): void
    {
        $this->settleUnderTiming(CarbonImmutable::parse('2026-11-18 12:00:00'));
        $this->stack->closeAt(CarbonImmutable::now()->subYears(5));

        $this->journal->asSystem(new PruneModelsCommand());

        $this->assertSame([], $this->settledAt(['frame-1', 'frame-2', 'frame-3']));
    }

    private function settleUnderTiming(CarbonImmutable $settledAt): void
    {
        $this->pass(function () use ($settledAt): void {
            $settlements = $this->settlements($settledAt);
            $this->app->make(EngineAccess::class)->withinCleanup(
                SaveFrameTimesCommand::CLEANUP_SCOPE,
                fn () => $this->app->make(CommandBus::class)->run(new SaveFrameTimesCommand($settlements)),
            );
        });
    }

    /**
     * @return list<FrameSettlement>
     */
    private function settlements(CarbonImmutable $settledAt): array
    {
        return array_map(
            fn (string $frameId) => FrameSettlement::at($this->target, $this->stack->id, $frameId, $settledAt),
            ['frame-1', 'frame-2', 'frame-3'],
        );
    }

    /**
     * @param  Closure(): void  $work
     */

    /**
     * When each of these frames settled, by frame id.
     *
     * @param  list<string>  $frameIds
     * @return array<string, mixed>
     */
    private function settledAt(array $frameIds): array
    {
        return $this->stack->engineFrameTimes()->whereIn('frame_id', $frameIds)->pluck('settled_at', 'frame_id')->all();
    }
}

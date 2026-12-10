<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\MoveOutput\MoveOutputCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Exceptions\MoveRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\StateBuilder;
use App\Deprecated\States\StartPayloads\OutputStart;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A run goes on under a number once: asked again, the move answers the same number; a run admitted to wait in the
 * foreground is refused, one that ended first gets none, and a number is never given twice nor read by another.
 */
#[TestsCommand(MoveOutputCommand::class)]
final class MoveOutputTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_numbered_run_replies_the_same_number_when_the_move_is_requested_again(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $output = $run->createProcessOutput();
        $output->moveOn(10);

        $this->assertSame($output->number, $this->app->make(CommandBus::class)->run(new MoveOutputCommand($run->id))->get());
    }

    public function test_a_number_given_before_the_move_moves_on_once(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Tests', 'php artisan test')
            ->runningSegment('Tests', new SegmentKey(1, 1, 'php'))
            ->processRunCalled('Tests');
        $run->recordSpawn();
        $number = $run->createProcessOutput()->number;
        $bus = $this->app->make(CommandBus::class);

        $this->journal->assertNoFrame('Runner', $this->outputState($run, $number));
        $this->travel($run->foreground_seconds + 1)->seconds();

        $this->assertSame([$number, $number], [
            $bus->run(new MoveOutputCommand($run->id))->get(),
            $bus->run(new MoveOutputCommand($run->id))->get(),
        ]);
        $this->assertTrue($run->processOutputs()->firstOrFail()->hasMovedOn());
    }

    public function test_numbers_rise_and_are_never_given_twice(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner');
        $first = $journal->createProcessRun('Read', 'cat composer.json')->createProcessOutput()->number;
        $second = $journal->createProcessRun('List', 'ls')->createProcessOutput()->number;

        $this->assertGreaterThan($first, $second);
    }

    public function test_a_foreground_run_is_refused_and_an_ended_one_gets_no_number(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $bus = $this->app->make(CommandBus::class);

        $this->assertThrows(fn () => $bus->run(new MoveOutputCommand($run->id)), MoveRefused::class);

        $run->markStopped('ended before its wait');

        $this->assertTrue($bus->run(new MoveOutputCommand($run->id))->isEmpty());
    }

    private function outputState(ProcessRun $run, int $number): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new OutputStart($run->id, $this->journal->agentCalled('Runner')->id, $number),
        );
    }
}

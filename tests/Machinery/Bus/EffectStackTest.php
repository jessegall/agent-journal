<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\Contracts\Pipable;
use App\Bus\Contracts\PipelineRunner;
use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Effects\EffectStack;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Effects\SettleEffect;
use App\Bus\Enums\EffectOutcome;
use App\Bus\Pipelines\Support\Step;
use RuntimeException;
use Tests\Fixtures\Effects\AcquireEffect;
use Tests\Fixtures\Effects\EffectHistory;
use Tests\Fixtures\Effects\IgnoreDownstreamFailure;
use Tests\Fixtures\Effects\RefuseEffect;
use Tests\Fixtures\Effects\RepeatNext;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(EffectStack::class)]
final class EffectStackTest extends TestCase
{
    public function test_a_resolved_effect_needs_an_owner_before_acquiring(): void
    {
        $input = new EffectHistory();
        $sequence = [Step::resolvedBy(static fn () => AcquireEffect::class)];

        $this->assertThrows(fn () => $this->pipelines()->runSteps($sequence, $input, EffectHistory::class), EffectRefused::class);
        $this->assertSame([], $input->events);
    }

    public function test_each_declared_iteration_is_released_once_and_in_reverse(): void
    {
        $input = new EffectHistory();
        $owner = new EffectStack();
        $steps = [Step::repeated(AcquireEffect::class, while: fn (EffectHistory $history) => count($history->events) < 3)];

        $this->runWithOwner($owner, $steps, $input);
        $effects = $this->app->make(SettleEffect::class);

        $this->assertTrue($effects->run($owner, EffectOutcome::RolledBack));
        $this->assertTrue($effects->run($owner, EffectOutcome::RolledBack));
        $this->assertSame(['acquire:0', 'acquire:1', 'acquire:2', 'release:2', 'release:1', 'release:0'], $input->events);
    }

    public function test_a_wrapping_pipe_cannot_call_an_effectful_continuation_twice(): void
    {
        $input = new EffectHistory();
        $owner = new EffectStack();
        $steps = [RepeatNext::class, AcquireEffect::class];

        $this->assertThrows(fn () => $this->runWithOwner($owner, $steps, $input), EffectRefused::class);
        $this->app->make(SettleEffect::class)->run($owner, EffectOutcome::RolledBack);

        $this->assertSame(['acquire:0', 'release:0'], $input->events);
    }

    public function test_a_wrapping_pipe_cannot_hide_a_downstream_failure(): void
    {
        $input = new EffectHistory();
        $owner = new EffectStack();
        $steps = [IgnoreDownstreamFailure::class, AcquireEffect::class, RefuseEffect::class];

        $this->assertThrows(fn () => $this->runWithOwner($owner, $steps, $input), RuntimeException::class);
        $this->app->make(SettleEffect::class)->run($owner, EffectOutcome::RolledBack);

        $this->assertSame(['acquire:0', 'release:0'], $input->events);
    }

    /** @param list<class-string<Pipable> | Step> $steps */
    private function runWithOwner(EffectStack $owner, array $steps, EffectHistory $input): EffectHistory
    {
        return $this->app->make(CurrentEffectStack::class)->within(
            $owner,
            static fn () => null,
            fn () => $this->pipelines()->runSteps($steps, $input, EffectHistory::class),
        );
    }

    private function pipelines(): PipelineRunner
    {
        return $this->app->make(PipelineRunner::class);
    }
}

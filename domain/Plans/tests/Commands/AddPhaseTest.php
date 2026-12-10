<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\AddPhase\AddPhaseCommand;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A user adds phases to a plan, each after the last; a plan that is not there is refused and adds
 * nothing.
 */
#[TestsCommand(AddPhaseCommand::class)]
final class AddPhaseTest extends TestCase
{
    use RefreshHookDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->createPlan('Release', 'Ship it.', PlanType::Build);
    }

    public function test_phases_are_added_each_after_the_last(): void
    {
        foreach ([
            'Read',
            'Build',
            'Check',
        ] as $title) {
            $this->journal->run(new AddPhaseCommand($this->plan->id, $title));
        }

        $phase = Phase::query()->where('plan_id', $this->plan->id)->orderBy('number')->pluck('title');

        $this->assertSame(
            ['Read', 'Build', 'Check'],
            $phase->all(),
        );
    }

    public function test_a_missing_plan_is_refused_and_adds_nothing(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run(new AddPhaseCommand('01jd8x0g9m3qz6v4k2t7r00000', 'Read')),
            PlanMissing::class,
        );

        $phase = Phase::query()->count();
        $this->assertSame(0, $phase);
    }
}

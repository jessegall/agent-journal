<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\EditPlan\EditPlanCommand;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A user changes a plan at the revision they read: what they name changes, the rest stays and the plan goes one
 * revision on; an edit at a stale revision is a conflict that keeps the newer text.
 */
#[TestsCommand(EditPlanCommand::class)]
final class EditPlanTest extends TestCase
{
    use RefreshHookDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->createPlan('First', 'First brief', PlanType::Build);
    }

    public function test_an_edit_changes_what_it_names_and_moves_the_revision_on(): void
    {
        $brief = 'Second brief';
        $revision = $this->journal->run(
            new EditPlanCommand($this->plan->id, 1, brief: $brief, type: PlanType::Fix),
        )->get();

        $this->plan->refresh();
        $this->assertSame(2, $revision);

        $this->assertSame(
            ['First', $brief, PlanType::Fix],
            [$this->plan->title, $this->plan->brief, $this->plan->type],
        );
    }

    public function test_an_edit_at_a_stale_revision_is_a_conflict_and_keeps_the_newer_text(): void
    {
        $this->journal->run(new EditPlanCommand($this->plan->id, 1, 'Second'));

        $this->assertThrows(
            fn () => $this->journal->run(new EditPlanCommand($this->plan->id, 1, 'Stale')),
            PlanRevisionChanged::class,
        );

        $this->assertSame(['Second', 2], [$this->plan->refresh()->title, $this->plan->revision]);
    }
}

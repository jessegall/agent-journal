<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery\Sharing;

use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Sharing\Support\Share\ShareScopeFinder;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\ShareContentRequest;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\Plan\PlanStructureEditor;
use Domain\Plans\Support\PlanShareProvider;
use Domain\Plans\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * A shared plan previews as a summary root: its title shows, while its phases stay out of the shared page and the
 * candidates.
 */
#[TestsMachinery(PlanShareProvider::class)]
final class PlanShareProviderTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'links',
        'phase_tasks',
        'phases',
        'plans',
        'tasks',
        'number_groups',
    ];

    private const string PLAN_TITLE = 'Version 6';

    private const string SECRET_PHASE = 'Secret phase';

    public function test_a_plan_previews_as_a_summary_root_without_its_phases(): void
    {
        $this->journal->owner();
        $plan = Plan::factory()->create(['title' => self::PLAN_TITLE, 'type' => PlanType::Build]);
        $this->app->make(PlanStructureEditor::class)->addPhase($plan, self::SECRET_PHASE);
        $budget = ShareBudget::forPreview($this->app->make(ReadMeter::class));

        $candidates = $this->app->make(ShareScopeFinder::class)->discover($plan->shareIdentity(), $budget);

        $content = $this->app->make(ShareRecordRegistry::class)->provider(Plan::linkType())->content(
            new ShareContentRequest($plan->shareIdentity()),
            $budget,
        );

        $this->assertSame(self::PLAN_TITLE, $candidates->root->title);
        $this->assertStringContainsString(self::PLAN_TITLE, $content->body);
        $this->assertStringNotContainsString(self::SECRET_PHASE, $content->body);
        $this->assertStringNotContainsString(self::SECRET_PHASE, (string) json_encode($candidates));
    }
}

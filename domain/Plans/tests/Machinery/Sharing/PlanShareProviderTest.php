<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery\Sharing;

use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\ShareContentRequest;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanShareProvider;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;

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
        Phase::create($plan, self::SECRET_PHASE);
        $budget = ShareBudget::forPreview($this->app->make(ReadMeter::class));

        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $preview = new SaveSharePreviewCommand($plan->shareIdentity(), [], $configuration->id);
        $candidates = $this->journal->asOwner($preview)->get()->candidates;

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

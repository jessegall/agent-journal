<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use App\Domains\DomainRegistry;
use App\Http\Responses\PageActionResponder;
use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Dtos\GroupReference;
use App\Settings\Enums\GroupSwitch;
use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the list of plans.
 */
#[TestsRoute('GET', 'plans.list')]
final class PlansControllerListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_lays_out_the_plans_its_search_finds(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $plans = $journal->fixtures(PlanFixtureBuilder::class);
        $example = $plans->createPlan('An example');
        $plans->createPlan('Something else');
        $label = "Plan {$example->number} · An example";

        $this->actingAs($journal->ownerUser())->get(route('plans.list', ['q' => 'example']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(PlansPageLayout::COMPONENT)
                ->where('filters.search.words', 'example')
                ->where('results.total', 1)
                ->where('results.items.0.label', $label)
                ->where('results.items.0.line', 'Journal · No tasks')
                ->where('frame.actions.primary.dialog', 'plan')
                ->missing('types')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(PlansDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }

    public function test_with_plans_switched_off_the_page_leads_to_its_switch_in_settings_and_says_why(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->asOwner(new SwitchSettingGroupCommand(new GroupReference('Core', DomainRegistry::switchKeyOf('Plans')), GroupSwitch::Off, 0));

        $this->actingAs($journal->ownerUser())
            ->get(route('plans.list'))
            ->assertRedirect(route('settings.group', ['settingGroup' => DomainRegistry::switchKeyOf('Plans')], false))
            ->assertInertiaFlash(PageActionResponder::NOTICE);
    }
}

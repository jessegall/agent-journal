<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use Domain\Rules\Http\Layouts\Rules\RulesPageLayout;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the list of rules.
 */
#[TestsRoute('GET', 'rules.list')]
final class RulesControllerListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_rules_its_search_finds_as_its_layout_with_none_selected(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $rules = $journal->fixtures(RuleFixtureBuilder::class)
            ->proposedRule('Tidy', 'Keep the service tidy', 'Owner')
            ->proposedRule('Quiet', 'Speak softly', 'Owner');
        $id = $rules->ruleCalled('Tidy')->id;

        $this->actingAs($journal->ownerUser())->get(route('rules.list', ['q' => 'service']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RulesPageLayout::COMPONENT)
                ->where('results.total', 1)
                ->where('results.items.0.key', $id)
                ->where('results.items.0.label', 'Keep the service tidy')
                ->where('filters.search.words', 'service')
                ->where('selectedKey', null)
                ->where('frame.note', null)
                ->missing('target')
                ->missing('request')
                ->missing('rules'),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(RulesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

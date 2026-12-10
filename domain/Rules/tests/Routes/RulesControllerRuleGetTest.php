<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use Domain\Rules\Enums\RuleStatus;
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
 * The owner opens a rule beside the list by its own address.
 */
#[TestsRoute('GET', 'rules.rule')]
final class RulesControllerRuleGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_rules_its_search_finds_as_its_layout_with_the_selected_one(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $rules = $journal->fixtures(RuleFixtureBuilder::class)
            ->proposedRule('Tidy', 'Keep the service tidy', 'Owner')
            ->proposedRule('Quiet', 'Speak softly', 'Owner');
        $id = $rules->ruleCalled('Tidy')->id;

        $this->actingAs($journal->ownerUser())->get(route('rules.rule', ['rule' => $id, 'q' => 'service']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RulesPageLayout::COMPONENT)
                ->where('results.total', 1)
                ->where('results.items.0.key', $id)
                ->where('results.items.0.label', 'Keep the service tidy')
                ->where('filters.search.words', 'service')
                ->where('selectedKey', $id)
                ->where('frame.note', null)
                ->where('target.id', $id)
                ->where('frame.slotComponent.path', 'pages/rules/partials/RuleReader')
                ->where('target.status', RuleStatus::Proposed->value)
                ->missing('request')
                ->missing('rules'),
        );
    }

    public function test_a_selected_rule_that_is_gone_leaves_a_notice(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('rules.rule', ['rule' => 'gone']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('target', null)->has('frame.slotComponent')->has('frame.start.title'),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(RulesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User)->parameters(['rule' => 'gone']);
    }
}

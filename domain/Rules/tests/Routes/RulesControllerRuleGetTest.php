<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Http\Layouts\Rules\RulesPageLayout;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
                ->where('layout.total', 1)
                ->where('layout.items.0.key', $id)
                ->where('layout.items.0.label', 'Keep the service tidy')
                ->where('layout.search.words', 'service')
                ->where('layout.selectedKey', $id)
                ->where('layout.note', null)
                ->where('target.id', $id)
                ->where('layout.slotComponent.path', 'pages/rules/partials/RuleReader')
                ->where('target.status', RuleStatus::Proposed->value)
                ->missing('request')
                ->missing('rules'),
        );
    }

    public function test_a_selected_rule_that_is_gone_leaves_a_notice(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('rules.rule', ['rule' => 'gone']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('target', null)->has('layout.slotComponent')->has('layout.start.title'),
        );
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(RulesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User)->parameters(['rule' => 'gone']);
    }
}

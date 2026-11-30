<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use App\Web\Creation\WindowFactory;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Http\Controllers\RulesController;
use Domain\Rules\Http\Windows\RulesWindow;
use Domain\Rules\Http\Windows\RulesWindowBuilder;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\Fixtures\RuleFixtures;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the list of rules.
 */
#[TestsRoute('GET', 'rules.list')]
final class ListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_its_filters_and_the_rules_they_find_with_the_chosen_one(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $rules = $journal->fixtures(RuleFixtures::class)->proposedRule('Tidy', 'Keep the desk tidy', 'Owner');
        $id = $rules->ruleCalled('Tidy')->id;

        $this->actingAs($journal->ownerUser())->get(route('rules.list', ['q' => 'desk', 'rule' => $id]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RulesController::PAGE)
                ->where('filters.q', 'desk')
                ->where('rules.total', 1)
                ->where('rules.rules.0.text', 'Keep the desk tidy')
                ->where('rules.rules.0.status', RuleStatus::Proposed->value)
                ->where('rules.selected.id', $id)
                ->where('rules.isSelectionMissing', false),
        );
    }

    public function test_the_pane_builds_compact_rows_and_a_full_link(): void
    {
        $this->journal->owner();
        $factory = new WindowFactory($this->app);
        $factory->register(RulesWindow::class, RulesWindowBuilder::class);

        $pane = $factory->create(RulesWindow::class, Request::create('/?q=example'))->props;

        $this->assertSame([], $pane->items);
        $this->assertSame('/rules?q=example', $pane->fullUrl);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

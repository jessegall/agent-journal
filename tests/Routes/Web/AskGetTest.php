<?php

declare(strict_types=1);

namespace Tests\Routes\Web;

use App\Asks\Commands\AskSupervisor\AskSupervisorCommand;
use App\Profiles\ProfileProposal;
use Domain\Tasks\TasksDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one ask an agent made.
 */
#[TestsRoute('GET', 'web.ask')]
final class AskGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_ask_opens_beside_the_asks_list_with_its_row_current_and_answers_nothing(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $visit = $this->actingAs($this->journal->ownerUser())->get(route($this->entry()->name, $call->parameters));

        $visit->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.children.1.children.0.children.0.children.0.rows.0.isCurrent', true)
                ->where('page.data.root.children.1.children.1.key', 'detail')
                ->where('page.data.root.children.1.children.1.children.1.children.0.key', 'type')
                ->where('page.data.root.children.1.children.1.children.2.rows.0.key', 'state')
                ->where('page.data.root.children.1.children.1.children.3.key', 'body')
                ->where('page.data.root.children.1.children.1.children.3.style', 'paragraph')
                ->missing('page.data.shown'),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()
            ->activatedProfile(ProfileProposal::fromConfiguration((array) config('journal.profiles')))
            ->agent('Requester', 'journal-worker');
        $journal->idleAgent('Supervisor', 'journal-code-reviewer');
        $ask = $journal->runAs('Requester', new AskSupervisorCommand('Which input?', 'first'));

        return RouteCall::as(Caller::User)->parameters([
            'ask' => $ask->id,
        ]);
    }
}

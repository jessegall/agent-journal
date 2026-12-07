<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Routes;

use Carbon\CarbonImmutable;
use Domain\Reminders\Http\Pages\Reminders\RemindersPage;
use Domain\Reminders\RemindersDomain;
use Domain\Reminders\Tests\Fixtures\ReminderFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens their reminders: the page sends one page of them.
 */
#[TestsRoute('GET', 'reminders.list')]
final class RemindersControllerListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_owners_reminders_on_the_page_requested_for(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $journal->fixtures(ReminderFixtureBuilder::class)
            ->reminder('Standup', 'Owner', CarbonImmutable::parse('2026-12-01 09:00'));

        $this->actingAs($journal->ownerUser())->get(route('reminders.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RemindersPage::COMPONENT)
                ->where('layout.pager.page', 1)
                ->where('layout.pager.lastPage', 1)
                ->where('layout.pager.prev_page_url', null)
                ->where('layout.pager.next_page_url', null)
                ->where('layout.items.0.label', 'Standup')
                ->where('layout.items.0.state', 'Open')
                ->where('layout.itemComponent.owner', 'Reminders'),
        );
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(RemindersDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

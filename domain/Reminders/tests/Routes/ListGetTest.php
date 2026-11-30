<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Routes;

use Carbon\CarbonImmutable;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Http\Controllers\RemindersController;
use Domain\Reminders\RemindersDomain;
use Domain\Reminders\Tests\Fixtures\ReminderFixtures;
use Illuminate\Http\Request;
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
final class ListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_owners_reminders_on_the_page_asked_for(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(ReminderFixtures::class)
            ->reminder('Standup', 'Owner', CarbonImmutable::parse('2026-12-01 09:00'));

        $this->actingAs($journal->ownerUser())->get(route('reminders.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(RemindersController::PAGE)
                ->where('reminders.page', 1)
                ->where('reminders.lastPage', 1)
                ->where('reminders.cards.0.title', 'Standup')
                ->where('reminders.cards.0.status', ReminderStatus::Open->value),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RemindersDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

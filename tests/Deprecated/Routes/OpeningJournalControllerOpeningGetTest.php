<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes;

use App\Deprecated\Http\Pages\Login\OpeningJournalPage;
use App\Deprecated\Http\Responses\Access\SignedInResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * After signing in the journal opens the page the user first asked for, or the home page.
 */
#[TestsRoute('GET', 'login.opening')]
final class OpeningJournalControllerOpeningGetTest extends GuardedRouteEntryTestCase
{
    public function test_it_opens_the_page_the_sign_in_kept(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())
            ->withSession([SignedInResponse::ADDRESS_FLASH_KEY => route('settings.setups')])
            ->get(route('login.opening'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(OpeningJournalPage::COMPONENT)
                ->where('address', route('settings.setups'))
                ->where('layout.title', 'Opening your journal')
                ->etc());
    }

    public function test_without_a_kept_page_it_opens_home(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())->get(route('login.opening'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(OpeningJournalPage::COMPONENT)
                ->where('address', route('home'))
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}

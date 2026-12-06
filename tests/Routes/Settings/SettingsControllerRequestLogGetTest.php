<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Http\Models\RequestLogEntry;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Requests\Log\RequestMask;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the request log in Settings by its own address.
 */
#[TestsRoute('GET', 'settings.request-log')]
final class SettingsControllerRequestLogGetTest extends GuardedRouteEntryTestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['request_logs'];

    public function test_the_address_opens_its_section(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.request-log'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'request-log')
                ->where('layout.selectedKey', 'request-log')
                ->etc(),
        );
    }

    public function test_the_address_sends_the_log_and_the_request_it_opens(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->get('/login');
        $id = RequestLogEntry::query()->sole()->id;
        $address = route('settings.request-log', ['entry' => $id]);

        $this->actingAs($journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->has('requestLog.items')
                ->where('openedRequest.item.path', '/login')
                ->where('openedRequest.maskedMark', RequestMask::MASKED)
                ->etc(),
        );
    }

    public function test_older_requests_scroll_independently_of_the_newest_requests(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->get('/login');
        $this->get('/no-such-page');
        $this->actingAs($journal->ownerUser());

        $initial = $this->get(route('settings.request-log'))->assertInertia(
            fn (AssertableInertia $page) => $page->has('requestLog.items', 2)
                ->has('olderRequests.items', 0)
                ->etc(),
        );
        $newest = $initial->inertiaProps('requestLog.items.0.id');
        $address = route('settings.request-log', ['beforeId' => $newest]);

        $this->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->has('requestLog.items', 3)
                ->has('olderRequests.items', 1)
                ->reloadOnly('olderRequests', fn (AssertableInertia $later) => $later
                    ->where('olderRequests.items.0.path', '/login')
                    ->missing('requestLog')
                    ->etc())
                ->etc(),
        );
    }

    public function test_another_section_reads_no_log(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('requestLog', null)->where('olderRequests', null)->where('openedRequest', null)->etc(),
        );
    }

    public function test_reading_the_log_raises_no_change_of_the_log(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->actingAs($journal->ownerUser());
        Event::fake([PageDataChanged::class]);

        $this->get(route('settings.request-log'));

        Event::assertNotDispatched(PageDataChanged::class, fn (PageDataChanged $changed) => $changed->data === PageData::RequestLog);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

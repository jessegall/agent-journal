<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\PageDataChanged;
use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->where('selectedKey', 'request-log')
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

    public function test_older_requests_continue_from_the_head_cursor_with_one_bounded_read_and_no_count(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->get('/login');
        $this->get('/no-such-page');
        $this->actingAs($journal->ownerUser());
        $newest = $this->get(route('settings.request-log'))->inertiaProps('requestLog.items.0.id');
        $address = route('settings.request-log', ['beforeId' => $newest]);
        $connection = DB::connection(new RequestLogEntry()->getConnectionName());
        $connection->enableQueryLog();

        $this->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->tap(fn () => $connection->flushQueryLog())->reloadOnly(
                'olderRequests',
                function (AssertableInertia $later) use ($connection): void {
                    $this->assertCount(1, self::readsOf($connection, 'request_logs'));
                    $this->assertCount(0, self::readsOf($connection, 'count('));
                    $later->where('olderRequests.items.0.path', '/login')->missing('requestLog')->etc();
                },
            )->etc(),
        );
    }

    public function test_no_cursor_reads_no_older_requests(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->get('/login');
        $this->actingAs($journal->ownerUser());
        $connection = DB::connection(new RequestLogEntry()->getConnectionName());
        $connection->enableQueryLog();

        $this->get(route('settings.request-log'))->assertInertia(
            fn (AssertableInertia $page) => $page->tap(fn () => $connection->flushQueryLog())->reloadOnly(
                'olderRequests',
                function (AssertableInertia $later) use ($connection): void {
                    $this->assertSame([], self::readsOf($connection, 'request_logs'));
                    $later->has('olderRequests.items', 0)->where('olderRequests.nextBeforeId', null)->etc();
                },
            )->etc(),
        );
    }

    public function test_a_forged_cursor_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())
            ->get(route('settings.request-log', ['beforeId' => 'forged']))
            ->assertSessionHasErrors('beforeId');
    }

    public function test_another_section_reads_no_log(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('requestLog', null)->where('olderRequests', null)->missing('openedRequest')->etc(),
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

    /**
     * The select queries the connection ran that hold the text.
     *
     * @return list<string>
     */
    private static function readsOf(Connection $connection, string $text): array
    {
        $queries = array_column($connection->getQueryLog(), 'query');
        $reads = array_filter($queries, static fn (string $query) => str_starts_with(strtolower($query), 'select'));

        return array_values(array_filter($reads, static fn (string $query) => str_contains($query, $text)));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

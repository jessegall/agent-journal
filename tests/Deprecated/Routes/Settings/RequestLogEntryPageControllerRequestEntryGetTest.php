<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Http\Requests\Log\RequestMask;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'settings.request-entry')]
final class RequestLogEntryPageControllerRequestEntryGetTest extends GuardedRouteEntryTestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['request_logs'];

    public function test_the_request_detail_is_loaded_separately_and_masked(): void
    {
        $call = $this->arrangedCall();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('settings.request-entry', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('openedRequest')
                ->where('openedRequestId', $call->parameters['entry'])
                ->reloadOnly('openedRequest', fn (AssertableInertia $detail) => $detail
                    ->where('openedRequest.item.path', '/login')
                    ->where('openedRequest.maskedMark', RequestMask::MASKED)
                    ->missing('requestLog')
                    ->etc())
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');
        $this->get('/login');

        return RouteCall::as(Caller::User)
            ->parameters(['entry' => RequestLogEntry::query()->sole()->id])
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

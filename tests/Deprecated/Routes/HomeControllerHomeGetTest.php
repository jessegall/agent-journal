<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes;

use App\Deprecated\Http\Pages\Home\HomePage;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Data\SetupEntryData;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Notifications\EveryRunTargetVisible;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The entry test of GET home: the owner reaches it, Home with no domain to open shows its own page, and the page is
 * kept encrypted in the browser's history.
 */
#[TestsRoute('GET', 'home')]
final class HomeControllerHomeGetTest extends GuardedRouteEntryTestCase
{
    public function test_home_shows_the_overview_with_the_week_figures_and_nothing_waiting(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(HomePage::COMPONENT)
                ->where('needs', [])
                ->where('figures.0.value', '0')
                ->has('headline')
                ->has('date')
                ->where('unread', null),
        );
    }

    public function test_a_selected_panel_leaves_unrelated_shared_values_out(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page->hasAll(['projects', 'drivers', 'navigation', 'notificationHead'])
                ->reloadOnly('projects', fn (AssertableInertia $partial) => $partial
                    ->where('viewer.type', 'owner')
                    ->where('selectedProject', null)
                    ->has('notificationHead.unread')
                    ->missingAll(['drivers', 'navigation', 'installation', 'shell'])
                    ->etc())
                ->etc(),
        );
    }

    public function test_the_owners_page_is_kept_encrypted_in_the_history(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $this->assertArrayHasKey('encryptHistory', $page->toArray()),
        );
    }

    public function test_every_visit_carries_the_exact_notification_head_of_the_owner(): void
    {
        $this->app->bind(RunNotificationTargetQuery::class, EveryRunTargetVisible::class);
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside()->notifyRunOutcomes('Owner', 1, 2);

        $this->actingAs($journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('notificationHead.unread', 2)
                ->has('notificationHead.items', 2)
                ->has('notificationHead.changesCursor')
                ->reloadOnly('projects', fn (AssertableInertia $partial) => $partial
                    ->where('notificationHead.unread', 2)
                    ->has('notificationHead.items', 2)
                    ->etc())
                ->etc(),
        );
    }

    public function test_the_owner_reads_an_older_history_page_and_the_changes_after_its_head(): void
    {
        $this->app->bind(RunNotificationTargetQuery::class, EveryRunTargetVisible::class);
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside()->notifyRunOutcomes('Owner', 1, 25);
        $head = $this->headOf($journal);
        $older = ['notificationPage' => $head['nextCursor']];

        $this->actingAs($journal->ownerUser())->get(route('home', $older))->assertInertia(
            fn (AssertableInertia $page) => $page->missing('notificationReceipts')
                ->reloadOnly('notificationReceipts', fn (AssertableInertia $history) => $history
                    ->has('notificationReceipts.items', 5)
                    ->missing('notificationChanges')
                    ->etc())
                ->etc(),
        );
        $since = ['since' => $head['changesCursor']];
        $this->actingAs($journal->ownerUser())->get(route('home', $since))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('notificationChanges', fn (AssertableInertia $replay) => $replay
                    ->where('notificationChanges.isReset', false)
                    ->missing('notificationReceipts')
                    ->etc())
                ->etc(),
        );
    }

    public function test_a_foreign_or_malformed_cursor_reads_as_a_reset_without_scroll_metadata(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside()->notifyRunOutcomes('Owner', 1, 1);
        $cursors = ['notificationPage' => 'not-a-cursor', 'since' => 'not-a-cursor'];

        $response = $this->actingAs($journal->ownerUser())->get(route('home', $cursors));

        $response->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('notificationReceipts', fn (AssertableInertia $history) => $history
                    ->where('notificationReceipts', ['isReset' => true])
                    ->etc())
                ->reloadOnly('notificationChanges', fn (AssertableInertia $replay) => $replay
                    ->where('notificationChanges', ['isReset' => true])
                    ->etc())
                ->etc(),
        );
    }

    public function test_two_opened_tool_calls_each_come_back_under_a_separate_key(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside();
        $planner = $this->toolCallOf('Planner', 'projects_list');
        $reviewer = $this->toolCallOf('Reviewer', 'projects_list');
        $toolCalls = ['toolCalls' => [$planner, $reviewer]];
        [$plannerKey, $reviewerKey] = ['agentToolCall_'.$planner, 'agentToolCall_'.$reviewer];

        $this->actingAs($journal->ownerUser())->get(route('home', $toolCalls))->assertInertia(
            fn (AssertableInertia $page) => $page->missing($plannerKey)
                ->reloadOnly([$plannerKey, $reviewerKey], fn (AssertableInertia $calls) => $calls
                    ->where($plannerKey.'.arguments', '{}')
                    ->where($reviewerKey.'.arguments', '{}')
                    ->has($plannerKey.'.reply')
                    ->has($reviewerKey.'.reply')
                    ->etc())
                ->etc(),
        );
    }

    public function test_a_call_named_under_another_agent_comes_back_as_none(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside();
        $callId = explode('_', $this->toolCallOf('Planner', 'projects_list'))[1];
        $this->journal->idleAgent('Reviewer');
        $forged = $this->journal->agentCalled('Reviewer')->id.'_'.$callId;
        $key = 'agentToolCall_'.$forged;

        $this->actingAs($journal->ownerUser())->get(route('home', ['toolCalls' => [$forged]]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly($key, fn (AssertableInertia $call) => $call
                ->where($key, null)
                ->etc())
                ->etc(),
        );
    }

    public function test_an_agent_tool_call_log_comes_back_under_its_key(): void
    {
        $journal = $this->journal->owner()->installProfiles()->setupsSetAside();
        $agentId = explode('_', $this->toolCallOf('Planner', 'projects_list'))[0];
        $key = 'agentToolCalls_'.$agentId;

        $this->actingAs($journal->ownerUser())->get(route('home', ['toolCallLogs' => [$agentId]]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly($key, fn (AssertableInertia $log) => $log
                ->has($key.'.items', 1)
                ->etc())
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->setupsSetAside();

        return RouteCall::as(Caller::User)
            ->expects(EnterSetupsCommand::class)
            ->reply(EnterSetupsCommand::class, new SetupEntryData([]));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    /**
     * The owner's notification head as the home page sends it.
     *
     * @return array<string, mixed>
     */
    private function headOf(TestJournal $journal): array
    {
        $page = $this->actingAs($journal->ownerUser())->get(route('home'))->viewData('page');

        return $page['props']['notificationHead'];
    }

    /**
     * The "<agentId>_<callId>" pair of the one call a started agent made with the tool.
     */
    private function toolCallOf(string $agent, string $tool): string
    {
        $this->journal->mcpTool($this->journal->signedStart($agent), $tool, []);
        $model = $this->journal->agentCalled($agent);
        $callId = $model->toolCalls()->sole()->id;

        return $model->id.'_'.$callId;
    }
}

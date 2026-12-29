<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Http\Controllers\ShowAutomationHistoryController;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(ShowAutomationHistoryController::class)]
final class ShowAutomationHistoryControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MakesAutomations;
    use SeedsInbox;

    public function test_the_newest_run_comes_first_with_why_it_ran_and_what_it_did(): void
    {
        $maker = $this->actor();
        $automation = $this->automationAt('2027-02-01T10:30');

        $this->withoutDesks();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $this->travel(1)->minutes();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('second')));

        $history = $this->getJson("/automations/{$automation->id}/history")->assertSuccessful();
        $newest = AutomationRun::query()->where('status', RunStatus::Succeeded)->sole();

        $this->assertCount(2, $history->json('runs'));
        $this->assertSame($newest->id, $history->json('runs.0.id'));
        $this->assertSame('2027-02-01T08:01:00Z', $history->json('runs.0.at'));
        $this->assertSame(__('automation.run_cause.run_now'), $history->json('runs.0.cause'));
        $this->assertSame("/desks/{$maker->actorId()}/notes/{$newest->id}", $history->json('runs.0.href'));
        $this->assertNull($history->json('runs.0.tryAgain'));
        $this->assertTrue($history->json('runs.1.hasFailed'));
        $this->assertSame(__('automation.refused.action_unavailable'), $history->json('runs.1.reason'));
        $this->assertNotNull($history->json('runs.1.tryAgain.href'));
    }

    public function test_its_buttons_try_a_run_again_and_run_the_automation_now(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->withoutDesks();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $history = $this->getJson("/automations/{$automation->id}/history");

        $this->post($history->json('runs.0.tryAgain.href'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('fixture_bookmarks', 1);

        $history = $this->getJson("/automations/{$automation->id}/history");

        $this->post($history->json('runNow.href'))->assertSessionHasNoErrors();
        $this->post($history->json('runNow.href'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('automation_runs', 2);
        $this->assertDatabaseCount('fixture_bookmarks', 2);
    }

    #[WritesRecords('a history of more runs than one query reads, which no test has the time to run one by one')]
    public function test_a_long_history_asks_about_each_chat_once_and_leaves_out_what_the_viewer_may_not_read(): void
    {
        $owner = $this->actor();
        $automation = $this->automationAt('2027-02-01T10:30');

        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));

        $mine = $this->openInbox('Mine', [$owner])->id;
        $other = $this->openInbox('Other', [$this->newActor()])->id;

        $this->reachFrom($mine);

        $url = "/automations/{$automation->id}/history";
        $short = count($this->queriesOn('inboxes', fn () => $this->getJson($url)->assertJsonCount(1, 'runs')));

        $this->copyRun(502, $mine);
        $this->copyRun(1, $other, from: 1000);

        $long = count($this->queriesOn('inboxes', fn () => $this->getJson($url)->assertJsonCount(503, 'runs')));

        $this->assertLessThanOrEqual($short + 1, $long);

        $ids = array_column($this->getJson($url)->json('runs'), 'id');
        $newestFirst = $ids;

        rsort($newestFirst);

        $this->assertSame($newestFirst, $ids);
    }

    public function test_who_may_only_read_sees_the_runs_without_buttons(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->withoutDesks();
        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $this->actor();

        $history = $this->getJson("/automations/{$automation->id}/history")->assertSuccessful();

        $this->assertCount(1, $history->json('runs'));
        $this->assertNull($history->json('runs.0.tryAgain'));
        $this->assertNull($history->json('runNow'));
    }

    /**
     * Has the one run reach from the chat.
     */
    #[WritesRecords('a run that reached from a chat, which only an automation of that chat makes')]
    private function reachFrom(string $inboxId): void
    {
        DB::table('automation_runs')->update(['source_place' => RecordReference::to(Inbox::class, $inboxId)->toText()]);
    }

    /**
     * Writes copies of the first run that reach from the chat.
     */
    #[WritesRecords('more runs than a test has time to make one by one')]
    private function copyRun(int $count, string $inboxId, int $from = 0): void
    {
        $first = (array) DB::table('automation_runs')->orderBy('id')->first();
        $rows = [];

        foreach (range($from + 1, $from + $count) as $number) {
            $rows[] = [
                ...$first,
                'id' => strtolower((string) Str::ulid()),
                'occurrence' => "copy-{$number}",
                'source_place' => RecordReference::to(Inbox::class, $inboxId)->toText(),
            ];
        }

        DB::table('automation_runs')->insert($rows);
    }
}

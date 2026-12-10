<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Setups;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Pages\ListPage\Enums\ItemMark;
use App\Deprecated\Http\Pages\Setups\AccountsPage;
use App\Deprecated\Http\Pages\Setups\ConnectPage;
use App\Deprecated\Http\Pages\Setups\LocalCommandPage;
use App\Deprecated\Http\Pages\Setups\RepositoryPage;
use App\Deprecated\Http\Pages\Setups\WelcomePage;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\SetupCatalogue;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A setup run shows the page of the step it is at, with where the owner stands in it.
 */
#[TestsRoute('GET', 'setups.show')]
final class ShowSetupControllerShowGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_new_run_shows_its_welcome_step(): void
    {
        $this->journal->owner()->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        $address = route('setups.show', ['run' => $run->id]);
        $stageCount = $this->journal->service(SetupCatalogue::class)->find($run->setup_key)->stageCount();

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(WelcomePage::COMPONENT)
                ->where('cursor.runId', $run->id)
                ->where('cursor.stage', null)
                ->where('cursor.stageCount', $stageCount)
                ->where('cursor.isLast', false)
                ->etc(),
        );
    }

    public function test_the_step_follows_the_event_of_its_run(): void
    {
        $this->journal->owner()->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();
        $runEvent = [PageData::SetupRun->eventNameFor($run->id)];

        $this->actingAs($this->journal->ownerUser())->get(route('setups.show', ['run' => $run->id]))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['cursor']['listeners'][0]['events'] === $runEvent
                && $page['liveProps']['layout']['listeners'][0]['events'] === $runEvent);
    }

    public function test_the_accounts_step_lists_the_owners_accounts_with_their_sign_in(): void
    {
        $journal = $this->journal;
        $run = $journal->welcomeRunAt('accounts');
        $journal->account('Work')->signInAccount('Work');
        $work = $journal->accountCalled('Work');

        $address = route('setups.show', ['run' => $run->id]);

        $this->actingAs($journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountsPage::COMPONENT)
                ->where('accountItems.0.key', $work->id)
                ->where('accountItems.0.mark', ItemMark::Done->value)
                ->has('driverChoices.0.line')
                ->where('projectNotes', [])
                ->etc(),
        );
    }

    public function test_the_accounts_step_reads_nothing_of_the_wizard_while_the_dialog_is_closed(): void
    {
        $journal = $this->journal;
        $run = $journal->welcomeRunAt('accounts');

        $this->actingAs($journal->ownerUser())->get(route('setups.show', ['run' => $run->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AccountsPage::COMPONENT)
                ->missing('addMethods')
                ->missing('addAttempts')
                ->missing('addRecords')
                ->etc(),
        );
    }

    public function test_opening_the_wizard_reads_its_methods_attempts_and_records_together(): void
    {
        $journal = $this->journal;
        $run = $journal->welcomeRunAt('accounts');
        $journal->account('Work')->signInAccount('Work');
        $work = $journal->accountCalled('Work');

        $this->actingAs($journal->ownerUser())->get(route('setups.show', ['run' => $run->id]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly(
                    ['addMethods', 'addAttempts', 'addRecords'],
                    fn (AssertableInertia $opened) => $opened
                        ->has('addMethods.0.methods')
                        ->has('addAttempts', 0)
                        ->where('addRecords.0.id', $work->id)
                        ->missing('accountItems')
                        ->missing('driverChoices')
                        ->etc(),
                )
                ->etc(),
        );
    }

    public function test_an_attempt_change_reads_only_the_attempts(): void
    {
        $journal = $this->journal;
        $run = $journal->welcomeRunAt('accounts');

        $this->actingAs($journal->ownerUser())->get(route('setups.show', ['run' => $run->id]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly(
                    'addAttempts',
                    fn (AssertableInertia $changed) => $changed
                        ->has('addAttempts', 0)
                        ->missing('addMethods')
                        ->missing('addRecords')
                        ->etc(),
                )
                ->etc(),
        );
    }

    public function test_the_connect_step_requests_another_project_once_the_journal_has_one(): void
    {
        $journal = $this->journal;
        $journal->project('website');
        $run = $journal->welcomeRunAt('connect');

        $address = route('setups.show', ['run' => $run->id]);

        $this->actingAs($journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(ConnectPage::COMPONENT)
                ->where('layout.title', ConnectPage::ANOTHER_TITLE)
                ->etc(),
        );
    }

    public function test_the_repository_step_offers_no_way_out_of_the_setup(): void
    {
        $run = $this->journal->welcomeRunAtRepository();

        $address = route('setups.show', ['run' => $run->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(RepositoryPage::COMPONENT)
                ->has('githubAccount.isConnected')
                ->missing('githubAccount.connectHref')
                ->etc(),
        );
    }

    public function test_the_folder_way_of_a_journal_on_the_owners_machine_shows_the_command_with_the_bridge_note(): void
    {
        $run = $this->journal->welcomeRunAt('local-command');

        $address = route('setups.show', ['run' => $run->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(LocalCommandPage::COMPONENT)
                ->has('notes', 1)
                ->where('instructions', [])
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->hiddenFrom('Member');
    }
}

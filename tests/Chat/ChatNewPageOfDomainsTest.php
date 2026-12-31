<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Claude;
use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Data\AgentChoiceData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ChatNewPage::class)]
final class ChatNewPageOfDomainsTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsStorage;
    use WritesUpdaterReports;

    public function test_the_place_menu_offers_to_connect_a_machine(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.connectMachineHref', route('settings.machines')));
    }

    public function test_the_form_offers_each_account_with_its_models_and_efforts(): void
    {
        $actorId = $this->actor()->actorId();

        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('accountOptions.0.label', 'Main')
            ->where('accountOptions.0.models.0', AgentChoiceData::from(Claude\Model::Sonnet)->toArray())
            ->has('accountOptions.0.efforts', count(Claude\Effort::cases()))
            ->where('form.start.model', Claude\Model::Sonnet->key())
            ->where('form.sendHref', route('chats.store'))
            ->where('choiceOptions.0.key', 'profile')
            ->where('choiceOptions.0.start', null)
            ->where('layout.currentKey', ChatTabData::NEW_CHAT)
            ->has('layout.tabs', 1));
    }

    public function test_without_a_project_on_a_machine_the_page_asks_and_offers_to_link_a_folder(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.asksWhere', true)
            ->where('form.offersLink', true)
            ->where('projectOptions.projects', fn (Collection $projects): bool => $projects
                ->whereNotNull('terminalCommand')
                ->isEmpty())
            ->where('startSection.canConnect', true));
    }

    public function test_a_project_whose_folder_lets_agents_work_has_its_terminal_command(): void
    {
        $this->projectWithFolderAgents($this->actor());

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projectOptions.projects.0.startCommand', null)
            ->where('projectOptions.projects.0.terminalCommand', fn (string $command): bool => str_ends_with(
                $command,
                '&& journal',
            )));
    }

    public function test_over_the_home_network_without_a_linked_project_the_message_box_opens_at_once(): void
    {
        $this->actor();

        $this->openHomeNetworkAt('https://journal.local');

        $this->app->make(UrlGenerator::class)->useOrigin('https://journal.local');

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.asksWhere', false)
            ->where('form.offersLink', false));
    }

    public function test_a_project_offers_its_folder_or_a_separate_copy_each_with_its_line(): void
    {
        $this->actor();

        Bus::fake();

        $this->readyProject();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projectOptions.projects.0.folders.0.value', FolderMode::ProjectFolder->value)
            ->where('projectOptions.projects.0.folders.0.note', __('projects.choices.folder.line'))
            ->where('projectOptions.projects.0.folders.1.value', FolderMode::SeparateCopy->value)
            ->where('projectOptions.projects.0.folders.1.note', __('projects.choices.copy.line'))
            ->where('startSection.connectingHref', '/chats/new?connecting=1'));
    }

    public function test_a_project_whose_folder_another_agent_writes_in_offers_no_project_folder(): void
    {
        $this->actor();

        Bus::fake();

        $busy = $this->readyProject();
        $free = $this->readyProject('/projects/beacon');
        $data = CreateStorageLockData::new('Ada');
        $storageId = $busy->getFolderStorage()->id;

        $this->dispatch(new CreateStorageLockCommand($busy->id, $storageId, $this->newActor()->actorId(), $data));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projectOptions.projects', fn (
                Collection $projects,
            ): bool => $this->isFolderOffered($projects, $busy->id) === false
                && $this->isFolderOffered($projects, $free->id)));
    }

    public function test_a_page_opened_for_a_project_starts_in_it(): void
    {
        $this->actor();

        Bus::fake();

        $project = $this->readyProject();

        $this->get("/chats/new?project={$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.start.project', $project->id));

        $this->get('/chats/new?project=missing')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.start.project', null));
    }

    public function test_the_project_list_ends_with_a_new_project_and_connecting_a_git_repository(): void
    {
        $this->actor();

        $ready = $this->readyProject();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('projectOptions.projects', 3)
            ->where('projectOptions.projects.0.option.value', $ready->id)
            ->where(
                'projectOptions.projects',
                fn (Collection $choices): bool => $choices->contains(
                    'option.dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ) && $choices->contains('createHref', route('projects.new.store', absolute: false)),
            )
            ->where(
                'projectOptions.projects',
                fn (Collection $choices): bool => $choices->contains(
                    'option.dialog.key',
                    DialogReferenceData::to(GithubProjectDialog::class)->key,
                ),
            ));
    }

    public function test_a_local_project_can_be_chosen_and_gives_the_command_that_starts_its_chat(): void
    {
        $actor = $this->actor();

        [$project, $code] = $this->waitingProject($actor);

        $this->sendReport($project, $code, "/Users/someone/it's mine");

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projectOptions.projects.0.option.value', $project->id)
            ->where('projectOptions.projects.0.option.isUnavailable', false)
            ->where('projectOptions.projects.0.startCommand', "cd '/Users/someone/it'\\''s mine' && journal"));
    }

    public function test_the_item_for_a_local_project_gives_its_command_and_expiry_once_its_project_is_made(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.component.owner', 'Projects')
            ->where('startSection.component.path', 'components/LocalChatStart')
            ->where('startSection.createHref', route('setup.connect.local.store'))
            ->where('startSection.command', null));

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.isConnecting', true)
            ->where('startSection.command', str_contains(?, '?opens=1'))
            ->where('startSection.expiresAt', fn (string $time): bool => $time !== '')
            ->where('startSection.startedChatHref', null));
    }

    public function test_a_folder_on_the_users_machine_is_not_offered_over_the_home_network(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.canConnect', true));

        $this->openHomeNetworkAt('https://journal.local');

        $this->app->make(UrlGenerator::class)->useOrigin('https://journal.local');

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.canConnect', false));
    }

    public function test_a_local_start_whose_command_ran_out_gives_a_new_one(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $this->get('/chats/new?connecting=1')->assertInertia(
            fn (AssertableInertia $page) => $page->where('startSection.renewal', null),
        );

        $this->travel(1)->hours();

        $renewal = $this->get('/chats/new?connecting=1')->inertiaProps('startSection.renewal');

        $this->post($renewal['href'])->assertRedirect();

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.command', str_contains(?, '?opens=1'))
            ->where('startSection.renewal', null));
    }

    public function test_a_chat_about_the_connected_project_opens_only_once_a_terminal_runs_in_it_after_the_start(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $oldInbox = $this->openInbox('Earlier', [$user, $agent]);

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                $oldInbox->id,
                DriverRun::hashOf('earlier'),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->travel(1)->minute();

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $setup = SetupProjectData::fromSession($this->app->make('session.store'))->get();
        $project = Project::findById($setup->projectId)->get();
        $target = RecordReference::of($project->holdingProject())->toText();

        $this->dispatch(new CreateLinkCommand(RecordReference::to(Inbox::class, $oldInbox->id)->toText(), $target));

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('startSection.startedChatHref', null),
        );

        $this->travel(1)->minute();

        $elsewhere = $this->openInbox('Elsewhere', [$user, $agent]);

        $this->beginTerminalRun($agent, $elsewhere->id);

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('startSection.startedChatHref', null),
        );

        $this->beginTerminalRun($agent, $oldInbox->id);

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('startSection.startedChatHref', route('chats.show', $oldInbox->id))
                ->reloadOnly('startSection', fn (AssertableInertia $reload) => $reload
                    ->missing('layout')
                    ->where('startSection.startedChatHref', route('chats.show', $oldInbox->id))),
        );
    }

    /**
     * Begins a run of the agent in a terminal about the chat.
     */
    private function beginTerminalRun(Actor $agent, string $inboxId): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                $inboxId,
                DriverRun::hashOf($inboxId),
                StreamJsonDriver::class,
                DriverRunType::Terminal,
            ),
        );
    }

    /**
     * Whether the project of the id offers its own folder, as the form sends it.
     *
     * @param  Collection<int, array{option: array{value: string}, folders: list<array{isUnavailable: bool}>}>  $projects
     * @param  string  $project
     * @return bool
     */
    private function isFolderOffered(Collection $projects, string $project): bool
    {
        $choice = $projects->firstWhere('option.value', $project);

        return $choice['folders'][0]['isUnavailable'] === false;
    }
}

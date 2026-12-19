<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Options\None;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatNewPage::class)]
final class ChatNewPageTest extends EngineTestCase
{
    /**
     * The chat a terminal started in the connected project.
     */
    use SeedsAccounts;

    use SeedsLinks;
    use SeedsStorage;

    public function test_the_form_offers_each_account_with_its_models_and_efforts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $actorId = $this->actor()->actorId();

        $data = CreateAccountData::new(new ClaudeAccountProvider(), 'a-setup-token', 'Main');

        $this->dispatch(new CreateAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAA', $data));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('form.accounts.0.label', 'Main')
            ->where('form.accounts.0.models', new ClaudeAccountProvider()->modelKeys())
            ->where('form.accounts.0.efforts', new ClaudeAccountProvider()->effortKeys())
            ->where('form.url', route('chats.store'))
            ->where('form.defaultProfile', null));
    }

    public function test_a_terminals_local_account_is_not_offered_for_a_chat_that_runs_on_the_server(): void
    {
        $this->actor();

        $data = CreateLocalAccountData::fromClaudeAccountProvider(new ClaudeAccountProvider());

        $this->dispatch(new CreateLocalAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAB', $data));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('form.accounts', []));
    }

    public function test_a_project_offers_its_folder_or_a_separate_copy_each_with_its_line(): void
    {
        $this->actor();

        Bus::fake();

        $this->readyProject();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.folderLabel', __('chat.pages.new.form_of.folder_label'))
            ->where('form.projects.0.folders.0.value', FolderMode::ProjectFolder->value)
            ->where('form.projects.0.folders.0.note', __('projects.choices.folder.line'))
            ->where('form.projects.0.folders.1.value', FolderMode::SeparateCopy->value)
            ->where('form.projects.0.folders.1.note', __('projects.choices.copy.line'))
            ->where('form.noProjectLine', __('chat.pages.new.form_of.no_project_line'))
            ->where('form.connectingHref', '/chats/new?connecting=1'));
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
            ->where('form.projects', fn (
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
            ->where('form.defaultProject', $project->id));

        $this->get('/chats/new?project=missing')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.defaultProject', null));
    }

    public function test_without_projects_the_form_offers_no_project(): void
    {
        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ProjectsDomain::class]))]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page->where('form.projects', []));
    }

    public function test_the_project_list_ends_with_a_new_project_and_connecting_a_git_repository(): void
    {
        $this->actor();

        $ready = $this->readyProject();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('form.projects', 3)
            ->where('form.projects.0.option.value', $ready->id)
            ->where(
                'form.projects',
                fn (Collection $choices): bool => $choices->contains('option.href', route('projects.add.new')),
            )
            ->where(
                'form.projects',
                fn (Collection $choices): bool => $choices->contains('option.href', route('projects.add.github')),
            ));
    }

    public function test_a_local_project_can_be_chosen_and_gives_the_command_that_starts_its_chat(): void
    {
        $actor = $this->actor();

        [$project, $code] = $this->waitingProject($actor);

        $this->sendReport($project, $code, "/Users/someone/it's mine");

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.projects.0.option.value', $project->id)
            ->where('form.projects.0.option.isUnavailable', false)
            ->where('form.projects.0.startCommand', "cd '/Users/someone/it'\\''s mine' && journal"));
    }

    public function test_the_item_for_a_local_project_gives_its_command_expiry_and_cancel_once_its_project_is_made(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.localStarts.0.createHref', route('setup.connect.local.store'))
            ->where('form.localStarts.0.command', null));

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.isConnecting', true)
            ->where('form.localStarts.0.command', str_ends_with(?, '.sh?opens=1" | sh'))
            ->where('form.localStarts.0.expiresAt', fn (string $time): bool => $time !== '')
            ->where('form.localStarts.0.cancelHref', route('setup.connect.local.destroy'))
            ->where('form.startedChatHref', null));
    }

    public function test_a_local_start_whose_command_ran_out_gives_a_new_one(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $this->get('/chats/new?connecting=1')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.localStarts.0.renewal', null),
        );

        $this->travel(1)->hours();

        $renewal = $this->get('/chats/new?connecting=1')->inertiaProps('form.localStarts.0.renewal');

        $this->post($renewal['href'])->assertRedirect();

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.localStarts.0.command', str_ends_with(?, '.sh?opens=1" | sh'))
            ->where('form.localStarts.0.renewal', null));
    }

    public function test_each_project_names_its_new_chat_numbered_past_the_names_of_the_viewers_chats(): void
    {
        $actor = $this->actor();

        Bus::fake();

        $project = $this->readyProject();
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->create(label: 'New chat', members: [$actor]);
        $inboxes->create(label: $project->name, members: [$actor]);
        $inboxes->create(label: "{$project->name} 2", members: [$actor]);

        $taken = __('chat.new_chat_name.taken', ['name' => $project->name]);

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.chatNames.0.project', null)
            ->where('form.chatNames.0.name', 'New chat 2')
            ->where('form.chatNames.1.project', $project->id)
            ->where('form.chatNames.1.name', "{$project->name} 3")
            ->where('form.chatNames.1.note', $taken));
    }

    public function test_a_chat_about_the_connected_project_opens_only_once_a_terminal_runs_in_it_after_the_start(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $oldInbox = $this->domain(InboxesApi::class)->create(label: 'Earlier', members: [$user, $agent]);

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

        $target = $this->get('/chats/new')->inertiaProps('form.localStarts.0.project');

        $this->dispatch(new CreateLinkCommand(RecordReference::to(Inbox::class, $oldInbox->id)->toText(), $target));

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.startedChatHref', null),
        );

        $this->travel(1)->minute();

        $elsewhere = $this->domain(InboxesApi::class)->create(label: 'Elsewhere', members: [$user, $agent]);

        $this->beginTerminalRun($agent, $elsewhere->id);

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.startedChatHref', null),
        );

        $this->beginTerminalRun($agent, $oldInbox->id);

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.startedChatHref', route('chats.show', $oldInbox->id)),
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

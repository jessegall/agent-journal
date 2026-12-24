<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude;
use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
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
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatNewPage::class)]
final class ChatNewPageTest extends EngineTestCase
{
    /**
     * The chat a terminal started in the connected project.
     */
    use SeedsAccounts;

    use SeedsLinks;
    use SeedsStorage;

    public function test_the_name_in_the_address_is_the_name_the_form_starts_with(): void
    {
        $this->actor();

        $this->get('/chats/new?name='.rawurlencode('Garden notes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.name', 'Garden notes'));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.name', null));
    }

    public function test_the_form_offers_each_account_with_its_models_and_efforts(): void
    {
        $actorId = $this->actor()->actorId();

        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('form.accounts.0.label', 'Main')
            ->where('form.accounts.0.models.0', AgentChoiceData::from(Claude\Model::Sonnet)->toArray())
            ->has('form.accounts.0.efforts', count(Claude\Effort::cases()))
            ->where('form.start.model', Claude\Model::Sonnet->key())
            ->where('form.sendHref', route('chats.store'))
            ->where('form.choices.0.key', 'profile')
            ->where('form.choices.0.start', null)
            ->where('layout.currentKey', ChatTabData::NEW_CHAT)
            ->has('layout.tabs', 1));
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
            ->where('form.projects.0.folders.0.value', FolderMode::ProjectFolder->value)
            ->where('form.projects.0.folders.0.note', __('projects.choices.folder.line'))
            ->where('form.projects.0.folders.1.value', FolderMode::SeparateCopy->value)
            ->where('form.projects.0.folders.1.note', __('projects.choices.copy.line'))
            ->where('form.startSection.connectingHref', '/chats/new?connecting=1'));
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
            ->where('form.start.project', $project->id));

        $this->get('/chats/new?project=missing')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.start.project', null));
    }

    public function test_without_projects_the_form_offers_no_project(): void
    {
        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ProjectsDomain::class]))]);

        $this->restartDomains();

        $this->actor();

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.projects', [])
            ->where('form.startSection', null));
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
                fn (Collection $choices): bool => $choices->contains(
                    'option.dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ) && $choices->contains('createHref', route('projects.new.store', absolute: false)),
            )
            ->where(
                'form.projects',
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
            ->where('form.projects.0.option.value', $project->id)
            ->where('form.projects.0.option.isUnavailable', false)
            ->where('form.projects.0.startCommand', "cd '/Users/someone/it'\\''s mine' && journal"));
    }

    public function test_the_item_for_a_local_project_gives_its_command_expiry_and_cancel_once_its_project_is_made(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.startSection.component.owner', 'Projects')
            ->where('form.startSection.component.path', 'components/LocalChatStart')
            ->where('form.startSection.createHref', route('setup.connect.local.store'))
            ->where('form.startSection.command', null));

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.startSection.isConnecting', true)
            ->where('form.startSection.command', str_contains(?, '?opens=1'))
            ->where('form.startSection.expiresAt', fn (string $time): bool => $time !== '')
            ->where('form.startSection.cancelHref', route('setup.connect.local.destroy'))
            ->where('form.startSection.startedChatHref', null));
    }

    public function test_a_local_start_whose_command_ran_out_gives_a_new_one(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new?connecting=1']);

        $this->get('/chats/new?connecting=1')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.startSection.renewal', null),
        );

        $this->travel(1)->hours();

        $renewal = $this->get('/chats/new?connecting=1')->inertiaProps('form.startSection.renewal');

        $this->post($renewal['href'])->assertRedirect();

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.startSection.command', str_contains(?, '?opens=1'))
            ->where('form.startSection.renewal', null));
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

        $setup = SetupProjectData::fromSession($this->app->make('session.store'))->get();
        $project = Project::findById($setup->projectId)->get();
        $target = RecordReference::of($project->holdingProject())->toText();

        $this->dispatch(new CreateLinkCommand(RecordReference::to(Inbox::class, $oldInbox->id)->toText(), $target));

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.startSection.startedChatHref', null),
        );

        $this->travel(1)->minute();

        $elsewhere = $this->domain(InboxesApi::class)->create(label: 'Elsewhere', members: [$user, $agent]);

        $this->beginTerminalRun($agent, $elsewhere->id);

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.startSection.startedChatHref', null),
        );

        $this->beginTerminalRun($agent, $oldInbox->id);

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('form.startSection.startedChatHref', route('chats.show', $oldInbox->id))
                ->reloadOnly('form', fn (AssertableInertia $reload) => $reload
                    ->missing('layout')
                    ->where('form.startSection.startedChatHref', route('chats.show', $oldInbox->id))),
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

    public function test_it_opens_with_what_the_newest_chat_runs_on(): void
    {
        Queue::fake();

        $this->actor();

        $account = $this->codexAccount('Main');

        $this->codexAccount('Newer');

        $this->post(route('chats.store'), self::valuesOn($account))->assertRedirect();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.start.account', $account)
            ->where('form.start.model', Codex\Model::Luna->key())
            ->where('form.start.effort', Codex\Effort::High->key())
            ->has('layout.tabs', 2)
            ->where('layout.tabs.1.key', ChatTabData::NEW_CHAT));
    }

    public function test_the_chat_starts_with_the_message_and_its_files_and_never_without_both(): void
    {
        Queue::fake();

        $this->actor();

        $values = self::valuesOn($this->codexAccount('Main'));
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Read me');

        $this->post(route('chats.store'), [
            ...$values,
            'files' => [$file],
        ])->assertRedirect();

        $chats = $this->domain(InboxesApi::class);
        $chat = $chats->findMany(InboxFilters::all()->limit(1))->first();
        $message = $chats->findMessages(MessageFilters::inInbox($chat->id)->withQuoteAndFiles()->last(1))->first();

        $this->assertSame($values['body'], $message->body);
        $this->assertCount(1, $message->attachedUploads());

        $this->withExceptionHandling()->post(route('chats.store'), [
            ...$values,
            'body' => '',
        ])->assertSessionHasErrors('body');
    }

    /**
     * What the page sends for a chat on the account.
     *
     * @param  string  $accountId
     * @return array<string, string>
     */
    private static function valuesOn(string $accountId): array
    {
        return [
            'body' => 'The export crashes',
            'account' => $accountId,
            'model' => Codex\Model::Luna->key(),
            'effort' => Codex\Effort::High->key(),
        ];
    }
}

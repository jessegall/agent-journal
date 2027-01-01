<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Journal;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\TerminalProgramData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Support\ElsewhereCard;
use App\Http\Support\NetworkVisit;
use Domain\Chat\Contracts\NewChatEntrySource;
use Domain\Chat\Contracts\StartRepositorySource;
use Domain\Chat\Data\AgentAccountChoiceData;
use Domain\Chat\Data\ChatFolderData;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatMachineData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\NewAgentChoiceData;
use Domain\Chat\Data\NewChatEntryData;
use Domain\Chat\Data\NewChatFormData;
use Domain\Chat\Data\NewChatProjectsData;
use Domain\Chat\Data\NewChatStartData;
use Domain\Chat\Data\NewChatStartSectionData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Domain\Chat\Data\StartRepositoryData;
use Domain\Chat\Http\Requests\NewChatRequest;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatFolderChoices;
use Domain\Chat\Support\ChatMachineChoices;
use Domain\Chat\Support\ChatTabReader;
use Domain\Chat\Support\NewAgentChoices;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page that starts a new chat with its first message, beside the tabs of the chats you have open.
 */
#[TypeScript]
#[Route('/chats/new', 'chats.new')]
#[PageRequest(NewChatRequest::class)]
final class ChatNewPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(ChatMachineChoices::class)]
    public ChatMachineChoices $machines;

    #[Hidden, FromContainer(ChatFolderChoices::class)]
    public ChatFolderChoices $folders;

    #[Hidden, FromContainer(NewAgentChoices::class)]
    public NewAgentChoices $choices;

    #[Hidden, FromContainer(ProjectChoiceReader::class)]
    public ProjectChoiceReader $projectChoices;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(AccountsApi::class)]
    public AccountsApi $accounts;

    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

    #[Hidden, FromContainer(Journal::class)]
    public Journal $journal;

    #[Hidden, FromContainer(NewChatRequest::class)]
    public NewChatRequest $request;

    #[Hidden, FromContainer(ChatTabReader::class)]
    public ChatTabReader $tabs;

    #[Hidden, FromContainer(ChatAgentReader::class)]
    public ChatAgentReader $chatAgents;

    #[Hidden, FromContainer(AccountProviderRegistry::class)]
    public AccountProviderRegistry $providers;

    #[Hidden, FromContainer(NetworkVisit::class)]
    public NetworkVisit $visit;

    #[Hidden, FromContainer(ElsewhereCard::class)]
    public ElsewhereCard $elsewhere;

    /**
     * The chats you have open, with the new one as the last tab.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadWithLateEvents(
            $this->layoutOf(...),
            fn (): array => $this->tabs->reloadEventsOf($this->current->actor(), $this->chatTabs()),
        );
    }

    /**
     * The panel of a chat, closed and without tabs, as there is no chat yet.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure(static fn (): PagePanelData => PagePanelData::from([
            'key' => 'chat',
            'label' => __('chat.panels.label'),
            'closeHref' => route('chats.new'),
        ]));
    }

    /**
     * The values of a dialog this page opens with, so a dialog that has one closes onto it at once.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $dialogValues {
        get => Lazy::closure(static fn (): array => ['project']);
    }

    /**
     * What the form of the new chat offers whatever happens to the projects and the machines.
     */
    #[Computed]
    public ClosureLazy|NewChatFormData $form {
        get => Lazy::closure($this->formOf(...));
    }

    /**
     * The accounts the chat can run on, read again when one is added, renamed or removed.
     *
     * @var LiveProp|list<AgentAccountChoiceData>
     */
    #[Computed]
    public LiveProp|array $accountOptions {
        get => DataResolver::liveReadOf($this->accountsOf(...), [AccountListEvent::class]);
    }

    /**
     * The accounts a chat on the viewer's own machine can run on, read again when the accounts change.
     *
     * @var LiveProp|list<AgentAccountChoiceData>
     */
    #[Computed]
    public LiveProp|array $machineAccountOptions {
        get => DataResolver::liveReadOf($this->machineAccountsOf(...), [AccountListEvent::class]);
    }

    /**
     * What other domains let the user choose for the agent, such as a profile, read again as each of them says.
     *
     * @var LiveProp|list<NewAgentChoiceData>
     */
    #[Computed]
    public LiveProp|array $choiceOptions {
        get => DataResolver::liveReadWithLateSignals($this->choices->offers(...), $this->choices->reloadSignals(...));
    }

    /**
     * The projects the chat can work in, read again when one to choose changes.
     */
    #[Computed]
    public LiveProp|NewChatProjectsData $projectOptions {
        get => DataResolver::liveReadWithLateSignals(
            $this->projectsOf(...),
            $this->projectChoices->reloadSignals(...),
        );
    }

    /**
     * The controls the source of the projects adds, such as for a folder that is being connected.
     *
     * @var LiveProp|Option<NewChatStartSectionData>
     */
    #[Computed]
    public LiveProp|Option $startSection {
        get => DataResolver::liveReadWithLateSignals(
            fn (): Option => $this->projectChoices->startSection($this->request),
            fn (): array => $this->projectChoices->startSignals($this->request),
        );
    }

    /**
     * The machines of the user the chat can work on, read again when one of them changes.
     *
     * @var LiveProp|list<ChatMachineData>
     */
    #[Computed]
    public LiveProp|array $machineOptions {
        get => DataResolver::liveReadWithLateSignals($this->machines->offers(...), $this->machines->reloadSignals(...));
    }

    /**
     * The folders of the viewer's own machines a chat can start in without a command.
     *
     * @var ClosureLazy|list<ChatFolderData>
     */
    #[Computed]
    public ClosureLazy|array $folderOptions {
        get => Lazy::closure($this->folders->offers(...));
    }

    /**
     * The tabs, read once for the request.
     *
     * @var list<ChatTabData>
     */
    private array $chatTabs;

    /**
     * The tabs stand at the top, with the page's name in the last one.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The page's Inertia component.
     */
    #[Override]
    public function component(): string
    {
        return 'chat/New';
    }

    /**
     * The projects to choose from, then the other ways to connect one.
     *
     * @return list<ProjectChoiceData>
     */
    private function projectList(): array
    {
        return $this->projectChoices->choicesFor($this->current->actor());
    }

    /**
     * The project the page was opened for, when the viewer may choose it.
     *
     * @param  list<ProjectChoiceData>  $projects
     * @return Option<string>
     */
    private function defaultProjectOf(array $projects): Option
    {
        $requestedProject = $this->request->requestedProject();
        $choices = array_map(self::valueOf(...), $projects);

        return $requestedProject->filter(in_array(?, $choices, true));
    }

    /**
     * The value the project choice sends.
     */
    private static function valueOf(ProjectChoiceData $choice): string
    {
        return $choice->option->value;
    }

    /**
     * The tabs of the viewer's chats, with that of the new one last.
     *
     * @return list<ChatTabData>
     */
    private function chatTabs(): array
    {
        return $this->chatTabs ??= $this->tabs->tabsWithNewChat($this->current->actor());
    }

    /**
     * The tabs, without a menu, as there is no chat yet.
     */
    private function layoutOf(): ChatLayoutData
    {
        return ChatLayoutData::builder()
            ->title($this->title())
            ->tabs($this->chatTabs())
            ->currentKey(ChatTabData::NEW_CHAT)
            ->tabsLabel(__('chat.layout.tabs_label'))
            ->listHref(route('chats.index'))
            ->menuSubject(__('chat.toolbar.menu_subject'))
            ->inputLabel(__('chat.layout.input_label'))
            ->outputLabel(__('chat.layout.output_label'))
            ->noOutputText(__('chat.layout.no_output_text'))
            ->build();
    }

    /**
     * The accounts the viewer may run an agent of this journal on.
     *
     * @return list<AgentAccountChoiceData>
     */
    private function accountsOf(): array
    {
        return $this->readyAccounts()->map(AgentAccountChoiceData::fromAccount(...))->values()->all();
    }

    /**
     * The logins of the journal that sign in on any machine, and for each other provider one choice for the sign-in of
     * the viewer's machine.
     *
     * @return list<AgentAccountChoiceData>
     */
    private function machineAccountsOf(): array
    {
        $viewerId = $this->current->actor()->actorId();
        $ready = $this->readyAccounts();

        $choices = $ready->filter(self::signsInElsewhere(...))->map(AgentAccountChoiceData::fromAccount(...));
        $choices = $choices->values()->all();

        foreach ($this->providers->all() as $provider) {
            if ($provider->signIn()->worksOnOtherMachines()) {
                continue;
            }

            $machine = $this->accounts->findFirst(AccountFilters::localOf($viewerId, $provider))->orElse(
                Option::fromValue($ready->first(
                    static fn (AccountContract $account): bool => $account->provider->equals($provider),
                )),
            );

            foreach ($machine as $account) {
                $choices[] = AgentAccountChoiceData::ofMachineSignIn($account);
            }
        }

        return $choices;
    }

    /**
     * Whether the login of the account works on a machine it was not made on.
     */
    private static function signsInElsewhere(AccountContract $account): bool
    {
        return $account->provider->signIn()->worksOnOtherMachines();
    }

    /**
     * The logins the journal holds that the viewer may use.
     *
     * @return Collection<string, covariant AccountContract>
     */
    private function readyAccounts(): Collection
    {
        return $this->accounts->findMany(AccountFilters::readyFor($this->current->actor()->actorId()));
    }

    /**
     * The projects, with the repository each opens.
     */
    private function projectsOf(): NewChatProjectsData
    {
        $projects = $this->projectList();

        return NewChatProjectsData::from([
            'projects' => $projects,
            'repositories' => $this->repositoriesOf($projects),
        ]);
    }

    /**
     * Builds what the chat can start with.
     */
    private function formOf(): NewChatFormData
    {
        $projects = $this->projectList();

        return NewChatFormData::builder()
            ->name($this->request->requestedName())
            ->start($this->startOf($projects, $this->readyAccounts()))
            ->entries($this->entries())
            ->accountDialog(DialogReferenceData::to(AddAccountDialog::class))
            ->sendHref(route('chats.store'))
            ->elsewhere($this->elsewhere->card())
            ->asksWhere($this->asksWhere($projects))
            ->terminals($this->terminals())
            ->offersLink(! $this->visit->isFromNetwork())
            ->connectMachineHref($this->machines->connectHref())
            ->build();
    }

    /**
     * Whether the page first asks where the chat works: not for an address that names something, and not where no command
     * can be given, over the home network without a project on a machine.
     *
     * @param  list<ProjectChoiceData>  $projects
     * @return bool
     */
    private function asksWhere(array $projects): bool
    {
        if (! $this->request->isBare()) {
            return false;
        }

        return ! $this->visit->isFromNetwork() || array_any($projects, self::hasTerminalCommand(...));
    }

    /**
     * Whether the project can be started from a terminal.
     */
    private static function hasTerminalCommand(ProjectChoiceData $choice): bool
    {
        return $choice->terminalCommand->isDefined();
    }

    /**
     * The programs a chat can start with in the user's own terminal.
     *
     * @return list<TerminalProgramData>
     */
    private function terminals(): array
    {
        return array_map(TerminalProgramData::ofProvider(...), $this->providers->all());
    }

    /**
     * The repository each of the projects opens, from every domain that opens one.
     *
     * @param  list<ProjectChoiceData>  $projects
     * @return list<StartRepositoryData>
     */
    private function repositoriesOf(array $projects): array
    {
        $values = array_map(self::valueOf(...), $projects);
        $repositories = [];

        foreach ($this->journal->extensions()->implementing(StartRepositorySource::class)->make() as $source) {
            array_push($repositories, ...$source->repositoriesOf($values, $this->current->actor()));
        }

        return $repositories;
    }

    /**
     * The other ways to start a chat that the domains which are switched on give.
     *
     * @return list<NewChatEntryData>
     */
    private function entries(): array
    {
        $entries = [];

        foreach ($this->journal->extensions()->implementing(NewChatEntrySource::class)->make() as $source) {
            array_push($entries, ...$source->entries());
        }

        return $entries;
    }

    /**
     * What is chosen at first: the project the page was opened for, and else what your newest chat runs on; the newest
     * account with its first model for your first chat.
     *
     * @param  list<ProjectChoiceData>  $projects
     * @param  Collection<string, covariant AccountContract>  $accounts
     * @return NewChatStartData
     */
    private function startOf(array $projects, Collection $accounts): NewChatStartData
    {
        $newest = $this->inboxes->findFirst(InboxFilters::shownTo($this->current->actor())->withMembers());
        $agent = $newest->flatMap($this->chatAgents->agentOf(...));

        $usedAccount = $agent->flatMap(
            static fn (AgentContract $agent): Option => Option::fromValue($accounts->get($agent->accountId)),
        );

        $account = $usedAccount->orElse(Option::fromValue($accounts->first()));
        $offered = $account->map(static fn (AccountContract $account): ProviderModels => $account->provider->models());
        $usedAgent = $agent->filter(static fn (): bool => $usedAccount->isDefined());

        $usedProject = $agent
            ->flatMap(fn (AgentContract $agent): Option => $this->projectChoices->locationOf($agent->actorId))
            ->map(static fn (ProjectLocationData $location): string => $location->value)
            ->filter(in_array(?, array_map(self::valueOf(...), $projects), true));

        return NewChatStartData::from([
            'account' => $account->map(static fn (AccountContract $account): string => $account->id),
            'model' => $usedAgent->map(static fn (AgentContract $agent): string => $agent->model->key())->orElse(
                $offered->map(static fn (ProviderModels $models): string => $models->keys()[0]),
            ),
            'effort' => $usedAgent->map(static fn (AgentContract $agent): string => $agent->effort->key())->orElse(
                $offered->map(static fn (ProviderModels $models): string => $models->defaultEffort()->key()),
            ),
            'project' => $this->defaultProjectOf($projects)->orElse($usedProject),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('chat.pages.new.title');
    }
}

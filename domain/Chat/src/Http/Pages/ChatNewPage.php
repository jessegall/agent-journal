<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\PagePanelData;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\LocalProjectStartData;
use Domain\Chat\Data\NewChatFormData;
use Domain\Chat\Data\NewChatStartData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Requests\NewChatRequest;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatTabReader;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ImageFilters;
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
final class ChatNewPage extends PageObject implements Screen
{
    /**
     * The most profiles to choose from.
     */
    private const int PROFILE_LIMIT = 100;

    /**
     * The most images to choose from.
     */
    private const int IMAGE_LIMIT = 100;

    #[Hidden, FromContainer(ProfilesApi::class)]
    public ProfilesApi $profiles;

    #[Hidden, FromContainer(ToolkitsApi::class)]
    public ToolkitsApi $toolkits;

    #[Hidden, FromContainer(ProjectChoiceReader::class)]
    public ProjectChoiceReader $projectChoices;

    #[Hidden, FromContainer(LinkReader::class)]
    public LinkReader $links;

    #[Hidden, FromContainer(DriverRunStore::class)]
    public DriverRunStore $runs;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

    #[Hidden, FromContainer(NewChatRequest::class)]
    public NewChatRequest $request;

    #[Hidden, FromContainer(ChatTabReader::class)]
    public ChatTabReader $tabs;

    #[Hidden, FromContainer(ChatAgentReader::class)]
    public ChatAgentReader $chatAgents;

    /**
     * The chats you have open, with the new one as the last tab.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadOf($this->layoutOf(...), ChatPageLayout::LAYOUT_EVENTS);
    }

    /**
     * The panel of a chat, closed and without tabs, as there is no chat yet.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure(static fn (): PagePanelData => PagePanelData::from([
            'key' => 'chat',
            'label' => __('chat.panel_of.label'),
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
     * What the new chat form shows and offers, read again as the projects to choose from change, such as when a local
     * project was linked and its chat started.
     */
    #[Computed]
    public LiveProp|NewChatFormData $form {
        get => DataResolver::liveReadOf($this->formOf(...), [
            ...$this->projectChoices->reloadSignals(),
            LinkEvent::class,
            DriverRunShownEvent::class,
        ]);
    }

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
    private function projectOptions(): array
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
     * The address of the chat started in the project a local start connects; none before it started.
     *
     * @param  list<LocalProjectStartData>  $localStarts
     * @return Option<string>
     */
    private function startedChatHrefOf(array $localStarts): Option
    {
        return Option::fromValue(array_last($localStarts))->flatMap($this->chatHrefStartedBy(...));
    }

    /**
     * The address of the chat about the start's project that a terminal began to run in since the start; none while none
     * did, so an earlier chat of a linked project opens only when a terminal continues it.
     *
     * @param  LocalProjectStartData  $start
     * @return Option<string>
     */
    private function chatHrefStartedBy(LocalProjectStartData $start): Option
    {
        if ($start->project->isEmpty() || $start->startedAt->isEmpty()) {
            return None::create();
        }

        $record = RecordReference::fromText($start->project->get());
        $since = CarbonImmutable::createFromTimestamp($start->startedAt->get());
        $subjects = array_map(InboxSubject::of(...), $this->links->idsWithSubject($record, Inbox::class));

        return $this->runs->firstTerminalRunForSubjects($subjects, $since)
            ->flatMap(static fn (DriverRun $run): Option => InboxSubject::inboxIdOf($run->subject))
            ->flatMap($this->inboxes->findById(...))
            ->map(self::chatHrefOf(...));
    }

    /**
     * The address of the chat.
     */
    private static function chatHrefOf(InboxContract $inbox): string
    {
        return route('chats.show', $inbox->id);
    }

    /**
     * The tabs, without a menu, as there is no chat yet.
     */
    private function layoutOf(): ChatLayoutData
    {
        return ChatLayoutData::builder()
            ->title($this->title())
            ->tabs($this->tabs->tabsWithNewChat($this->current->actor()))
            ->currentKey(ChatTabData::NEW_CHAT)
            ->tabsLabel(__('chat.layout_of.tabs_label'))
            ->listHref(route('chats.index'))
            ->menuSubject(__('chat.toolbar.menu_subject'))
            ->inputLabel(__('chat.layout_of.input_label'))
            ->outputLabel(__('chat.layout_of.output_label'))
            ->noOutputText(__('chat.layout_of.no_output_text'))
            ->build();
    }

    /**
     * Builds what the chat can start with.
     */
    private function formOf(): NewChatFormData
    {
        $profiles = $this->profiles->findMany(ProfileFilters::all()->limit(self::PROFILE_LIMIT))->values();
        $images = $this->toolkits->findMany(ImageFilters::live()->limit(self::IMAGE_LIMIT))->values();
        $projects = $this->projectOptions();
        $accounts = Account::query()->held()->allowedFor($this->current->actor()->actorId())->newestFirst()->get();
        $localStarts = $this->projectChoices->localStarts($this->request->session());

        return NewChatFormData::builder()
            ->name($this->request->requestedName())
            ->projects($projects)
            ->accounts($accounts->values()->all())
            ->profiles($profiles->all())
            ->images($images->all())
            ->start($this->startOf($projects, $accounts, $profiles))
            ->localStarts($localStarts)
            ->isConnecting($this->request->isConnecting())
            ->connectingHref($this->request->connectingAddress())
            ->startedChatHref($this->startedChatHrefOf($localStarts))
            ->accountDialog(DialogReferenceData::to(AddAccountDialog::class))
            ->sendHref(route('chats.store'))
            ->build();
    }

    /**
     * What is chosen at first: the project the page was opened for, and else what your newest chat runs on; the newest
     * account with its first model for your first chat.
     *
     * @param  list<ProjectChoiceData>  $projects
     * @param  Collection<int, Account>  $accounts
     * @param  Collection<int, ProfileContract>  $profiles
     * @return NewChatStartData
     */
    private function startOf(array $projects, Collection $accounts, Collection $profiles): NewChatStartData
    {
        $newest = $this->inboxes->findMany(InboxFilters::shownTo($this->current->actor())->withMembers()->limit(1))->first();
        $agent = Option::fromValue($newest)->flatMap($this->chatAgents->agentOf(...));

        $usedAccount = $agent->flatMap(
            static fn (AgentContract $agent): Option => Option::fromValue($accounts->firstWhere('id', $agent->accountId)),
        );

        $account = $usedAccount->orElse(Option::fromValue($accounts->first()));
        $usedAgent = $agent->filter(static fn (): bool => $usedAccount->isDefined());
        $shipped = $profiles->first(static fn (ProfileContract $profile): bool => $profile->isShippedDefault());

        $usedProject = $agent
            ->flatMap(fn (AgentContract $agent): Option => $this->projectChoices->locationOf($agent->actorId))
            ->map(static fn (ProjectLocationData $location): string => $location->value)
            ->filter(in_array(?, array_map(self::valueOf(...), $projects), true));

        return NewChatStartData::from([
            'account' => $account->map(static fn (Account $account): string => $account->id),
            'model' => $usedAgent->map(static fn (AgentContract $agent): string => $agent->model->key())->orElse(
                $account->map(static fn (Account $account): string => $account->firstModelKey()),
            ),
            'effort' => $usedAgent->map(static fn (AgentContract $agent): string => $agent->effort->key())->orElse(
                $account->map(static fn (Account $account): string => $account->defaultEffortKey()),
            ),
            'profile' => Option::fromValue($shipped)->map(static fn (ProfileContract $profile): string => $profile->id),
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

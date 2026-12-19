<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\LocalProjectStartData;
use Domain\Chat\Data\NewChatFormData;
use Domain\Chat\Data\NewChatNameData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Http\Requests\NewChatRequest;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page that starts a new chat: its name, the profile and project it starts from, and the account, model and effort
 * its agent runs on.
 */
#[TypeScript]
#[Route('/chats/new', 'chats.new')]
final class ChatNewPage extends PageObject implements Screen
{
    /**
     * The most profiles to choose from.
     */
    private const int PROFILE_LIMIT = 100;

    #[Hidden, FromContainer(ProfilesApi::class)]
    public ProfilesApi $profiles;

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

    /**
     * The page's title, as the shell shows it.
     */
    #[Computed]
    public string $title {
        get => __('chat.pages.new.title');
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
            DriverRunEvent::class,
        ]);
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
        $subjects = array_map(InboxSubject::of(...), $this->links->idsLinkedTo($record, Inbox::class));

        return $this->runs->firstTerminalRunForSubjects($subjects, $since)
            ->flatMap(static fn (DriverRun $run): Option => InboxSubject::inboxIdOf($run->subject))
            ->flatMap($this->inboxes->find(...))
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
     * Builds the new chat form.
     */
    private function formOf(): NewChatFormData
    {
        $offered = $this->profiles->findMany(ProfileFilters::all()->limit(self::PROFILE_LIMIT));
        $shipped = $offered->first(static fn (ProfileContract $profile): bool => $profile->isShippedDefault());

        $defaultProfile = Option::fromValue($shipped)
            ->map(static fn (ProfileContract $profile): string => $profile->id);

        $projects = $this->projectOptions();
        $accounts = Account::query()->held()->newestFirst()->get()->all();
        $addAccountHref = route('accounts.index');
        $url = route('chats.store');
        $localStarts = $this->projectChoices->localStarts($this->request->session());

        return NewChatFormData::builder()
            ->title(__('chat.pages.new.form_of.title'))
            ->nameLabel(__('chat.pages.new.form_of.name_label'))
            ->namePlaceholder(__('chat.pages.new.form_of.name_placeholder'))
            ->profileLabel(__('chat.pages.new.form_of.profile_label'))
            ->noProfileLabel(__('chat.pages.new.form_of.no_profile_label'))
            ->profiles($offered->values()->all())
            ->defaultProfile($defaultProfile)
            ->projectLabel(__('chat.pages.new.form_of.project_label'))
            ->noProjectLabel(__('chat.pages.new.form_of.no_project_label'))
            ->noProjectLine(__('chat.pages.new.form_of.no_project_line'))
            ->projects($projects)
            ->defaultProject($this->defaultProjectOf($projects))
            ->folderLabel(__('chat.pages.new.form_of.folder_label'))
            ->agentLabel(__('chat.pages.new.form_of.agent_label'))
            ->accounts(array_values($accounts))
            ->modelLabel(__('chat.pages.new.form_of.model_label'))
            ->effortLabel(__('chat.pages.new.form_of.effort_label'))
            ->noAccountText(__('chat.pages.new.form_of.no_account_text'))
            ->addAccountLabel(__('chat.pages.new.form_of.add_account_label'))
            ->addAccountLine(__('chat.pages.new.form_of.add_account_line'))
            ->addAccountHref($addAccountHref)
            ->startLabel(__('chat.pages.new.form_of.start_label'))
            ->localStarts($localStarts)
            ->isConnecting($this->request->isConnecting())
            ->connectingHref($this->request->connectingAddress())
            ->startedChatHref($this->startedChatHrefOf($localStarts))
            ->startCommandLine(__('chat.pages.new.form_of.start_command_line'))
            ->url($url)
            ->chatNames($this->chatNamesOf($projects))
            ->moreWaysLabel(__('chat.pages.new.form_of.other_ways_label'))
            ->build();
    }

    /**
     * The name a new chat gets in each project and in none, numbered past the names of the viewer's chats.
     *
     * @param  list<ProjectChoiceData>  $projects
     * @return list<NewChatNameData>
     */
    private function chatNamesOf(array $projects): array
    {
        $chats = $this->inboxes->findMany(InboxFilters::forActor($this->current->actor()));
        $taken = $chats->map(self::labelOf(...))->values()->all();
        $placeholder = __('chat.pages.new.form_of.name_placeholder');
        $openable = array_filter($projects, static fn (ProjectChoiceData $choice): bool => $choice->isProject());

        $projectNames = array_map(
            self::projectChatNameOf(?, $taken),
            $openable,
        );

        return [NewChatNameData::firstFree($placeholder, $taken), ...array_values($projectNames)];
    }

    /**
     * The name of the viewer's chat.
     */
    private static function labelOf(InboxContract $inbox): string
    {
        return $inbox->label;
    }

    /**
     * The name a new chat gets in the project.
     *
     * @param  ProjectChoiceData  $choice
     * @param  list<string>  $taken
     * @return NewChatNameData
     */
    private static function projectChatNameOf(ProjectChoiceData $choice, array $taken): NewChatNameData
    {
        $project = new Some($choice->option->value);

        return NewChatNameData::firstFree($choice->option->label, $taken, $project);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->title;
    }
}

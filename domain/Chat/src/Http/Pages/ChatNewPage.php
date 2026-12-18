<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Sessions\Models\DriverRun;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\CreationOptionData;
use App\Http\Data\LocalProjectStartData;
use App\Http\Data\ProjectChoiceData;
use App\Http\Pages\PageObject;
use App\Http\ProjectChoices\ProjectChoiceReader;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\SetupOptionReader;
use Domain\Chat\Data\NewChatFormData;
use Domain\Chat\Data\NewChatNameData;
use Domain\Chat\Http\Requests\NewChatRequest;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page that starts a new chat: its name, the profile and project it starts from, and the account, model and effort
 * its agent runs on.
 */
#[TypeScript]
#[Route('/chats/new', 'chats.new')]
final class ChatNewPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(ProfilesApi::class)]
    public ProfilesApi $profiles;

    #[Hidden, FromContainer(ProjectChoiceReader::class)]
    public ProjectChoiceReader $projectChoices;

    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $setupOptions;

    #[Hidden, FromContainer(LinkReader::class)]
    public LinkReader $links;

    #[Hidden, FromContainer(ChatAgentReader::class)]
    public ChatAgentReader $chatAgents;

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
     * The workspaces an agent on a project may work in, each with its line: the project folder itself or a separate copy.
     *
     * @return list<CreationOptionData>
     */
    private static function folderOptions(): array
    {
        return [
            CreationOptionData::from([
                'value' => FolderMode::ProjectFolder->value,
                'label' => __('chat.pages.new.form_of.project_folder'),
                'note' => __('chat.pages.new.form_of.project_folder_line'),
                'icon' => Icon::Project,
            ]),
            CreationOptionData::from([
                'value' => FolderMode::SeparateCopy->value,
                'label' => __('chat.pages.new.form_of.separate_copy'),
                'note' => __('chat.pages.new.form_of.separate_copy_line'),
                'icon' => Icon::Copy,
            ]),
        ];
    }

    /**
     * The projects to choose from, then the other ways to connect one.
     *
     * @return list<ProjectChoiceData>
     */
    private function projectOptions(): array
    {
        $actor = $this->current->actor();

        return [
            ...$this->projectChoices->choicesFor($actor),
            ...$this->setupOptions->newChatChoices(),
        ];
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
     * The address of the newest chat about the start's project whose agent began a run since the start; none while
     * none did, so an earlier chat of a linked project opens only when its session is continued.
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
        $since = $start->startedAt->get();
        $chatIds = $this->links->idsLinkedTo($record, Inbox::class);
        $started = array_filter($chatIds, $this->hasRunSince(?, $since));

        return Option::fromValue(array_last($started))->map(self::chatHrefOf(...));
    }

    /**
     * The address of the chat.
     */
    private static function chatHrefOf(string $inboxId): string
    {
        return route('chats.show', ['inbox' => $inboxId]);
    }

    /**
     * Whether the chat's agent began a run at or after the Unix time; no for a chat that is gone.
     */
    private function hasRunSince(string $inboxId, int $since): bool
    {
        return $this->inboxes->find($inboxId)
            ->flatMap($this->chatAgents->agentOf(...))
            ->flatMap(fn (AgentResource $agent): Option => $this->runs->newestRunOf($agent->actorId))
            ->filter(static fn (DriverRun $run): bool => $run->created_at->getTimestamp() >= $since)
            ->isDefined();
    }

    /**
     * Builds the new chat form.
     */
    private function formOf(): NewChatFormData
    {
        $profileModels = $this->profiles->all();
        $profiles = $profileModels->all();
        $defaultProfile = $this->profiles->shippedDefault()->map(static fn (ProfileResource $profile): string => $profile->id);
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
            ->profiles(array_values($profiles))
            ->defaultProfile($defaultProfile)
            ->projectLabel(__('chat.pages.new.form_of.project_label'))
            ->noProjectLabel(__('chat.pages.new.form_of.no_project_label'))
            ->noProjectLine(__('chat.pages.new.form_of.no_project_line'))
            ->projects($projects)
            ->defaultProject($this->defaultProjectOf($projects))
            ->folderLabel(__('chat.pages.new.form_of.folder_label'))
            ->folderOptions(self::folderOptions())
            ->busyFolderNote(__('chat.pages.new.form_of.busy_folder_note'))
            ->copyUnavailableNote(__('chat.pages.new.form_of.copy_unavailable_note'))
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
            ->startedChatHref($this->startedChatHrefOf($localStarts))
            ->startCommandLine(__('chat.pages.new.form_of.start_command_line'))
            ->url($url)
            ->chatNames($this->chatNamesOf($projects))
            ->otherWaysLabel(__('chat.pages.new.form_of.other_ways_label'))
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
        $taken = $this->inboxes->forActor($this->current->actor())->map(self::labelOf(...))->values()->all();
        $placeholder = __('chat.pages.new.form_of.name_placeholder');
        $openable = array_filter($projects, self::isProject(...));

        $projectNames = array_map(
            self::projectChatNameOf(?, $taken),
            $openable,
        );

        return [
            self::chatNameOf($placeholder, $taken),
            ...array_values($projectNames),
        ];
    }

    /**
     * The name of the viewer's chat.
     */
    private static function labelOf(InboxResource $inbox): string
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

        return self::chatNameOf($choice->option->label, $taken, $project);
    }

    /**
     * Whether the choice is a project a chat starts in, not a way to connect one.
     */
    private static function isProject(ProjectChoiceData $choice): bool
    {
        return $choice->option->href === null;
    }

    /**
     * The first of the name, the name 2, the name 3 and so on that no chat of the viewer has, in the project or in none.
     *
     * @param  string  $base
     * @param  list<string>  $taken
     * @param  Option<string>  $project
     * @return NewChatNameData
     */
    private static function chatNameOf(string $base, array $taken, Option $project = new None()): NewChatNameData
    {
        $name = $base;

        for ($number = 2; in_array($name, $taken, true); $number++) {
            $name = "{$base} {$number}";
        }

        $note = self::takenNoteOf($base, $name);

        return NewChatNameData::from(['project' => $project, 'name' => $name, 'note' => $note]);
    }

    /**
     * Why the name has a number: the viewer already has a chat of the plain name; none when it has no number.
     *
     * @param  string  $base
     * @param  string  $name
     * @return Option<string>
     */
    private static function takenNoteOf(string $base, string $name): Option
    {
        if ($name === $base) {
            return None::create();
        }

        return new Some(__('chat.pages.new.chat_name_of.taken_note', ['name' => $base]));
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

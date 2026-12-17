<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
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
use Domain\Chat\Http\Requests\NewChatRequest;
use Domain\Chat\Support\RecordChatReader;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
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

    #[Hidden, FromContainer(RecordChatReader::class)]
    public RecordChatReader $recordChats;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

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
            ...$this->projectChoices->invalidatedBy(),
            LinkEvent::class,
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

        return $requestedProject->filter(static fn (string $id): bool => in_array($id, $choices, true));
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
        $project = Option::fromValue(array_last($localStarts))
            ->flatMap(static fn (LocalProjectStartData $start): Option => $start->project);

        return $project->map(RecordReference::fromText(...))->flatMap($this->newestChatHrefOf(...));
    }

    /**
     * The address of the newest chat about the record; none while no chat is about it.
     *
     * @param  RecordReference  $record
     * @return Option<string>
     */
    private function newestChatHrefOf(RecordReference $record): Option
    {
        $inboxId = Option::fromValue(array_last($this->recordChats->chatIdsOf($record)));

        return $inboxId->map(static fn (string $id): string => route('chats.show', ['inbox' => $id]));
    }

    /**
     * Builds the new chat form.
     */
    private function formOf(): NewChatFormData
    {
        $profileModels = $this->profiles->all();
        $profiles = $profileModels->all();
        $defaultProfile = $this->profiles->shippedDefault()->map(static fn (Profile $profile): string => $profile->id);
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
            ->build();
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

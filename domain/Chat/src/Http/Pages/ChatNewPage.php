<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Projects\Enums\FolderMode;
use App\Enums\Icon;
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
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Override;
use PhpOption\Option;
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
    #[Hidden, FromContainer(ProfilesApi::class)]
    public ProfilesApi $profiles;

    #[Hidden, FromContainer(ProjectChoiceReader::class)]
    public ProjectChoiceReader $projectChoices;

    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $setupOptions;

    #[Hidden, FromContainer(ActorsApi::class)]
    public ActorsApi $actors;

    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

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
     * What the new chat form shows and offers.
     */
    #[Computed]
    public ClosureLazy|NewChatFormData $form {
        get => Lazy::closure($this->formOf(...));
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
     * The address of the chat an agent started in the folder a local start linked; none before it started.
     *
     * @param  list<LocalProjectStartData>  $localStarts
     * @return Option<string>
     */
    private function startedChatHrefOf(array $localStarts): Option
    {
        $startedActorId = Option::fromValue(array_last($localStarts))
            ->flatMap(static fn (LocalProjectStartData $start): Option => $start->startedActorId);

        return $startedActorId->flatMap($this->actors->find(...))->flatMap($this->newestChatHrefOf(...));
    }

    /**
     * The address of the agent's newest chat; none when it is in no chat yet.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    private function newestChatHrefOf(Actor $agent): Option
    {
        $inbox = Option::fromValue($this->inboxes->forActor($agent)->first());

        return $inbox->map(static fn (Inbox $chat): string => route('chats.show', ['inbox' => $chat->id]));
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

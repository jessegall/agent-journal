<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\PageObject;
use Domain\Chat\Data\NewChatFormData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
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
final class ChatNewPage extends PageObject
{
    #[Hidden, FromContainer(ProfilesApi::class)]
    public ProfilesApi $profiles;

    #[Hidden, FromContainer(ProjectsApi::class)]
    public ProjectsApi $projects;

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
     * Builds the new chat form.
     */
    private function formOf(): NewChatFormData
    {
        $profileModels = $this->profiles->all();
        $profiles = $profileModels->all();
        $defaultProfile = $this->profiles->shippedDefault()->map(static fn (Profile $profile): string => $profile->id);
        $projects = $this->projects->all()->map(self::projectOption(...))->all();
        $accounts = Account::query()->newestFirst()->get()->all();
        $addAccountHref = route('accounts.index');
        $url = route('chats.store');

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
            ->projects(array_values($projects))
            ->agentLabel(__('chat.pages.new.form_of.agent_label'))
            ->accounts(array_values($accounts))
            ->modelLabel(__('chat.pages.new.form_of.model_label'))
            ->effortLabel(__('chat.pages.new.form_of.effort_label'))
            ->noAccountText(__('chat.pages.new.form_of.no_account_text'))
            ->addAccountLabel(__('chat.pages.new.form_of.add_account_label'))
            ->addAccountHref($addAccountHref)
            ->startLabel(__('chat.pages.new.form_of.start_label'))
            ->url($url)
            ->build();
    }

    /**
     * The choice of a project.
     */
    private static function projectOption(Project $project): CreationOptionData
    {
        return CreationOptionData::from(['value' => $project->id, 'label' => $project->name]);
    }
}

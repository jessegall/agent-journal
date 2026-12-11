<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\PageObject;
use Domain\Chat\Data\NewChatAccountData;
use Domain\Chat\Data\NewChatFormData;
use Domain\Chat\Data\NewChatProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesStore;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;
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
final class ChatNewPage extends PageObject
{
    #[Hidden, FromContainer(ProfilesStore::class)]
    public ProfilesStore $profiles;

    #[Hidden, FromContainer(ProjectsStore::class)]
    public ProjectsStore $projects;

    /**
     * The page's title, as the shell shows it.
     */
    public string $title = 'New chat';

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
    public function component(): string
    {
        return 'chat/New';
    }

    /**
     * Builds the new chat form.
     */
    private function formOf(): NewChatFormData
    {
        $profileModels = $this->profiles->listQuery()->get();
        $profiles = $profileModels->map(NewChatProfileData::ofProfile(...))->all();
        $shippedDefault = Option::fromValue($profileModels->firstWhere('name', ProfilesStore::DEFAULT_PROFILE));
        $defaultProfile = $shippedDefault->map(static fn (Profile $profile): string => $profile->id);
        $projects = $this->projects->listQuery()->get()->map(self::projectOption(...))->all();
        $accounts = Account::query()->newestFirst()->get()->map(NewChatAccountData::ofAccount(...))->all();
        $addAccountHref = route('accounts.index');
        $url = route('chats.store');

        return NewChatFormData::from([
            'title' => 'New chat',
            'nameLabel' => 'Name',
            'namePlaceholder' => 'New chat',
            'profileLabel' => 'Profile',
            'noProfileLabel' => 'No profile',
            'profiles' => array_values($profiles),
            'defaultProfile' => $defaultProfile,
            'projectLabel' => 'Project',
            'noProjectLabel' => 'No project',
            'projects' => array_values($projects),
            'agentLabel' => 'Agent',
            'accounts' => array_values($accounts),
            'modelLabel' => 'Model',
            'effortLabel' => 'Effort',
            'noAccountText' => 'Add an account first, so an agent has something to run on.',
            'addAccountLabel' => 'Add an account',
            'addAccountHref' => $addAccountHref,
            'startLabel' => 'Start chat',
            'url' => $url,
        ]);
    }

    /**
     * The choice of a project.
     */
    private static function projectOption(Project $project): CreationOptionData
    {
        return new CreationOptionData($project->id, $project->name);
    }
}

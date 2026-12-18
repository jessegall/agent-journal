<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ScriptBindingProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Instructions\Contracts\InstructionFilterProvider;
use App\Engine\Instructions\Contracts\InstructionPlaceholderProvider;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Projects\Contracts\DockerAccessProvider;
use App\Engine\Publishing\Contracts\InternalAgentSourceProvider;
use App\Engine\Publishing\Contracts\PublishedChangeProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Events\UserCreated;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Events\ProfileHiddenValuesUpdated;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Http\Pages\ImageShowPage;
use Domain\Profiles\Http\Pages\ImagesPage;
use Domain\Profiles\Http\Pages\NewImagePage;
use Domain\Profiles\Http\Pages\ProfileAgentsPage;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Http\Tabs\ImagesTab;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Instructions\ProfileInstructionFilter;
use Domain\Profiles\Instructions\ProfileNamePlaceholder;
use Domain\Profiles\Instructions\ProfileToolsPlaceholder;
use Domain\Profiles\Listeners\ShippedProfileCreator;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Mcp\Tools\IndexProfilesTool;
use Domain\Profiles\Mcp\Tools\IndexToolkitImagesTool;
use Domain\Profiles\Mcp\Tools\SaveToolkitSelectionTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Publishing\HiddenProfileAgentSource;
use Domain\Profiles\Scripting\ProfileScriptBinding;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\States\ValidateChangesState;
use Domain\Profiles\Support\ProfileDockerAccess;
use Domain\Profiles\Support\ProfileToolkitChoiceSource;
use Domain\Toolkits\Contracts\ToolkitChoiceSourceProvider;
use Domain\Toolkits\Contracts\ToolkitsTabProvider;
use Domain\Toolkits\ToolkitsDomain;
use Override;

/**
 * The Profiles domain: the settings an agent starts with: which program and model it runs on, and the brief it starts
 * from.
 */
final readonly class ProfilesDomain implements ActionMarkProvider, DockerAccessProvider, Domain, InstructionFilterProvider, InstructionPlaceholderProvider, InstructionSourceProvider, InternalAgentSourceProvider, PublishedChangeProvider, ScreenProvider, ScriptBindingProvider, ToolkitChoiceSourceProvider, ToolkitsTabProvider
{
    #[Override]
    public function title(): string
    {
        return __('profiles.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('profiles.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ToolkitsDomain::class,
                AgentsDomain::class,
                ActorsDomain::class,
                NotificationsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return ProfilesApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateProfileCommand::class,
            UpdateProfileCommand::class,
            DeleteProfileCommand::class,
            DuplicateProfileCommand::class,
            AddProfileAgentCommand::class,
            CreateHiddenProfileCommand::class,
            AddHiddenProfileAgentCommand::class,
            SaveToolkitSelectionCommand::class,
            ArrangeToolkitSelectionCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('profiles.mark.request'), Icon::IdCard);

        return [
            new ActionDefinition('profiles', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexProfilesTool::class,
            CreateProfileTool::class,
            UpdateProfileTool::class,
            DeleteProfileTool::class,
            AddProfileAgentTool::class,
            IndexToolkitImagesTool::class,
            SaveToolkitSelectionTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            UserCreated::class => [
                ShippedProfileCreator::class,
            ],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'profile' => Profile::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ProfileSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [
            ProfileRootState::class,
            ValidateChangesState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('profiles.index', __('profiles.navigation.label'), Icon::IdCard, section: NavigationSection::Main, position: 40),
        );
    }

    #[Override]
    public function instructionSources(): array
    {
        return [
            ProfileBriefSource::class,
        ];
    }

    #[Override]
    public function instructionPlaceholders(): array
    {
        return [
            ProfileNamePlaceholder::class,
            ProfileToolsPlaceholder::class,
        ];
    }

    #[Override]
    public function internalAgentSources(): array
    {
        return [
            HiddenProfileAgentSource::class,
        ];
    }

    #[Override]
    public function instructionFilters(): array
    {
        return [
            ProfileInstructionFilter::class,
        ];
    }

    #[Override]
    public function publishedChangeEvents(): array
    {
        return [
            ProfileUpdated::class,
            ProfileHiddenValuesUpdated::class,
            ProfileAgentAdded::class,
        ];
    }

    #[Override]
    public function scriptBindings(): array
    {
        return [
            ProfileScriptBinding::class,
        ];
    }

    #[Override]
    public function screens(): array
    {
        return [
            ProfilesIndexPage::class,
            ProfileShowPage::class,
            ProfileAgentsPage::class,
            ImagesPage::class,
            NewImagePage::class,
            ImageShowPage::class,
        ];
    }

    #[Override]
    public function toolkitChoiceSources(): array
    {
        return [
            ProfileToolkitChoiceSource::class,
        ];
    }

    #[Override]
    public function toolkitsTabs(): array
    {
        return [
            ImagesTab::class,
        ];
    }

    #[Override]
    public function dockerAccess(): string
    {
        return ProfileDockerAccess::class;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Publishing\Attributes\Publishes;
use App\Enums\Icon;
use App\Events\UserCreated;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Instructions\InstructionsDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\RemoveShippedProfile\RemoveShippedProfileCommand;
use Domain\Profiles\Commands\SaveToolkitSelection\SaveToolkitSelectionCommand;
use Domain\Profiles\Commands\SwitchProfileInstruction\SwitchProfileInstructionCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Events\ProfileHiddenValuesUpdated;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Http\Pages\ProfileAgentsPage;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Http\Pages\ProfileToolkitsPage;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Instructions\ProfileInstructionAudience;
use Domain\Profiles\Instructions\ProfileInstructionFilter;
use Domain\Profiles\Instructions\ProfileNamePlaceholder;
use Domain\Profiles\Instructions\ProfileToolsPlaceholder;
use Domain\Profiles\Jobs\WriteShippedProfiles;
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
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\States\ValidateChangesState;
use Domain\Profiles\Support\ProfileDockerAccess;
use Domain\Profiles\Support\ProfileToolkitChoiceSource;
use Domain\Toolkits\ToolkitsDomain;
use Override;

/**
 * The Profiles domain: the settings an agent starts with: which driver and model it runs on, and the brief it starts
 * from.
 */
#[Publishes(ProfileUpdated::class, ProfileHiddenValuesUpdated::class, ProfileAgentAdded::class)]
#[Registers(
    models: ['profile' => Profile::class],
    commands: [
        WriteShippedProfileCommand::class,
        RemoveShippedProfileCommand::class,
        CreateProfileCommand::class,
        UpdateProfileCommand::class,
        SwitchProfileInstructionCommand::class,
        DeleteProfileCommand::class,
        DuplicateProfileCommand::class,
        AddProfileAgentCommand::class,
        AddHiddenProfileAgentCommand::class,
        SaveToolkitSelectionCommand::class,
        ArrangeToolkitSelectionCommand::class,
    ],
    tools: [
        IndexProfilesTool::class,
        CreateProfileTool::class,
        UpdateProfileTool::class,
        DeleteProfileTool::class,
        AddProfileAgentTool::class,
        IndexToolkitImagesTool::class,
        SaveToolkitSelectionTool::class,
    ],
    states: [ProfileRootState::class, ValidateChangesState::class],
    pages: [ProfilesIndexPage::class, ProfileShowPage::class, ProfileAgentsPage::class, ProfileToolkitsPage::class],
    extensions: [WriteShippedProfiles::class,
        ProfileBriefSource::class,
        ProfileDockerAccess::class,
        ProfileNamePlaceholder::class,
        ProfileToolsPlaceholder::class,
        HiddenProfileAgentSource::class,
        ProfileInstructionFilter::class,
        ProfileInstructionAudience::class,
        ProfileToolkitChoiceSource::class,
    ],
)]
final readonly class ProfilesDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('profiles.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('profiles.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, ToolkitsDomain::class, AgentsDomain::class, NotificationsDomain::class],
            optional: [CommentsDomain::class, InstructionsDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [UserCreated::class => [ShippedProfileCreator::class]];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'profiles.index',
                __('profiles.navigation.label'),
                Icon::IdCard,
                section: NavigationSection::Main,
                position: 40,
            ),
        );
    }
}

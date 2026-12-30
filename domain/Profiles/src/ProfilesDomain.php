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
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Instructions\InstructionsDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\AllowAddressRequest\AllowAddressRequestCommand;
use Domain\Profiles\Commands\BringBackProfile\BringBackProfileCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteAgentProfile\DeleteAgentProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DenyAddressRequest\DenyAddressRequestCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\KeepProfileValues\KeepProfileValuesCommand;
use Domain\Profiles\Commands\RefreshShippedProfiles\RefreshShippedProfilesCommand;
use Domain\Profiles\Commands\RemoveShippedProfile\RemoveShippedProfileCommand;
use Domain\Profiles\Commands\ResetProfile\ResetProfileCommand;
use Domain\Profiles\Commands\SwitchProfileInstruction\SwitchProfileInstructionCommand;
use Domain\Profiles\Commands\TakeBackProfileReset\TakeBackProfileResetCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Events\AddressesRequested;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Events\ProfileHiddenValuesUpdated;
use Domain\Profiles\Events\ProfileShippedPartsChanged;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Events\ProfileValuesKept;
use Domain\Profiles\Http\AddressRequestCard;
use Domain\Profiles\Http\Extensions\NewAgentProfile;
use Domain\Profiles\Http\Extensions\ProfileMenuHeading;
use Domain\Profiles\Http\Pages\ProfileAccessPage;
use Domain\Profiles\Http\Pages\ProfileAgentsPage;
use Domain\Profiles\Http\Pages\ProfileBriefPage;
use Domain\Profiles\Http\Pages\ProfileNewPage;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Instructions\AddressPermissionPlaceholder;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Instructions\ProfileInstructionAudience;
use Domain\Profiles\Instructions\ProfileInstructionFilter;
use Domain\Profiles\Instructions\ProfileNamePlaceholder;
use Domain\Profiles\Instructions\ProfileToolsPlaceholder;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Domain\Profiles\Listeners\DeleteProfileChoiceOfDeletedAgent;
use Domain\Profiles\Listeners\ShippedProfileCreator;
use Domain\Profiles\Listeners\ShowAddressRequest;
use Domain\Profiles\Listeners\UndockAddressRequest;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Mcp\Tools\IndexProfilesTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Publishing\HiddenProfileAgentSource;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\States\ValidateChangesState;
use Domain\Profiles\Support\AgentCheckAddresses;
use Domain\Profiles\Support\AutomationPermission;
use Domain\Profiles\Support\FolderCommandPermission;
use Domain\Profiles\Support\ProfileAddressExtension;
use Domain\Profiles\Support\ProfileAgentChoiceSource;
use Domain\Profiles\Support\ProfileDockerAccess;
use Domain\Profiles\Support\ProfileSkills;
use Domain\Profiles\Support\ProfileStartLock;
use Domain\Profiles\Support\ProfileToolkitChoiceSource;
use Domain\Profiles\Support\ProfileWebAccess;
use Domain\Profiles\Support\WaitingAddressSource;
use Domain\Projects\ProjectsDomain;
use Domain\Skills\SkillsDomain;
use Domain\Toolkits\ToolkitsDomain;
use Override;

/**
 * The Profiles domain: the settings an agent starts with: which driver and model it runs on, and the brief it starts
 * from.
 */
#[Publishes(
    ProfileUpdated::class,
    ProfileHiddenValuesUpdated::class,
    ProfileAgentAdded::class,
    ProfileValuesKept::class,
    ProfileShippedPartsChanged::class,
)]
#[Registers(
    models: [
        'profile' => Profile::class,
        'address_request' => AddressRequest::class,
    ],
    commands: [
        WriteShippedProfileCommand::class,
        RefreshShippedProfilesCommand::class,
        RemoveShippedProfileCommand::class,
        CreateProfileCommand::class,
        UpdateProfileCommand::class,
        SwitchProfileInstructionCommand::class,
        DeleteProfileCommand::class,
        ResetProfileCommand::class,
        KeepProfileValuesCommand::class,
        TakeBackProfileResetCommand::class,
        BringBackProfileCommand::class,
        DeleteAgentProfileCommand::class,
        DuplicateProfileCommand::class,
        AddProfileAgentCommand::class,
        AddHiddenProfileAgentCommand::class,
        AllowAddressRequestCommand::class,
        DenyAddressRequestCommand::class,
    ],
    tools: [
        IndexProfilesTool::class,
        CreateProfileTool::class,
        UpdateProfileTool::class,
        DeleteProfileTool::class,
        AddProfileAgentTool::class,
    ],
    states: [ProfileRootState::class, ValidateChangesState::class],
    pages: [
        ProfilesIndexPage::class,
        ProfileNewPage::class,
        ProfileShowPage::class,
        ProfileBriefPage::class,
        ProfileAccessPage::class,
        ProfileAgentsPage::class,
    ],
    extensions: [
        WaitingAddressSource::class,
        AutomationPermission::class,
        FolderCommandPermission::class,
        WriteShippedProfiles::class,
        ProfileBriefSource::class,
        ProfileAddressExtension::class,
        AgentCheckAddresses::class,
        ProfileDockerAccess::class,
        ProfileStartLock::class,
        ProfileWebAccess::class,
        AddressPermissionPlaceholder::class,
        ProfileNamePlaceholder::class,
        ProfileToolsPlaceholder::class,
        HiddenProfileAgentSource::class,
        ProfileInstructionFilter::class,
        ProfileInstructionAudience::class,
        ProfileToolkitChoiceSource::class,
        AddressRequestCard::class,
        NewAgentProfile::class,
        ProfileAgentChoiceSource::class,
        ProfileSkills::class,
        ProfileMenuHeading::class,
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
            optional: [
                AutomationDomain::class,
                ChatDomain::class,
                CommentsDomain::class,
                InstructionsDomain::class,
                ProjectsDomain::class,
                SkillsDomain::class,
            ],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AddressesRequested::class => [ShowAddressRequest::class],
            AgentDeleted::class => [DeleteProfileChoiceOfDeletedAgent::class],
            AddressRequestDecided::class => [UndockAddressRequest::class],
            UserCreated::class => [ShippedProfileCreator::class],
        ];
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
                words: [__('profiles.navigation.words')],
            ),
        );
    }
}

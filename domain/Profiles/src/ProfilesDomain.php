<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Events\UserCreated;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Events\ProfileRequirementsFailed;
use Domain\Profiles\Listeners\NotifyProfileOwner;
use Domain\Profiles\Listeners\ShippedProfileCreator;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\States\ProfileRootState;

/**
 * The Profiles domain: the settings an agent starts with: which program and model it runs on, and the brief it starts
 * from.
 */
final readonly class ProfilesDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
            NotificationsDomain::class,
        ];
    }

    public function api(): string
    {
        return ProfilesApi::class;
    }

    public function commands(): array
    {
        return [
            CreateProfileCommand::class,
            UpdateProfileCommand::class,
            DeleteProfileCommand::class,
            AddProfileAgentCommand::class,
            CreateHiddenProfileCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateProfileTool::class,
            UpdateProfileTool::class,
            DeleteProfileTool::class,
            AddProfileAgentTool::class,
        ];
    }

    public function listeners(): array
    {
        return [
            UserCreated::class => [
                ShippedProfileCreator::class,
            ],
            ProfileRequirementsFailed::class => [
                NotifyProfileOwner::class,
            ],
        ];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'profile' => Profile::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new ProfileSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [
            ProfileRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('profiles.index', 'Profiles', Icon::IdCard));
    }

    public function childPages(): array
    {
        return [];
    }
}

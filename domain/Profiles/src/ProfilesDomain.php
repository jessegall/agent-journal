<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Events\UserCreated;
use App\Http\Enums\Icon;
use Domain\Profiles\Commands\CreateProfile\CreateProfileHandler;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileHandler;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileHandler;
use Domain\Profiles\Listeners\CreateShippedProfiles;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;

/**
 * The Profiles domain: the settings an agent starts with: which program and model it runs on, and the brief it starts
 * from.
 */
final readonly class ProfilesDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateProfileHandler::class,
            UpdateProfileHandler::class,
            DeleteProfileHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateProfileTool::class,
            UpdateProfileTool::class,
            DeleteProfileTool::class,
        ];
    }

    public function listeners(): array
    {
        return [UserCreated::class => [CreateShippedProfiles::class]];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['profile' => Profile::class];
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
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'profiles.index',
                'Profiles',
                Icon::Profiles,
            ),
        );
    }
}

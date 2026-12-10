<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileHandler;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileHandler;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileHandler;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Profiles domain: the settings an agent starts with: which program and model it runs on, and the brief it starts from. The one way in for every other part.
 */
final readonly class ProfilesDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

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
        return [];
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
            new NavigationItem('profiles.index', 'Profiles', Icon::Profiles),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The profile with the id, if there is one.
     *
     * @return Option<Profile>
     */
    public function find(string $id): Option
    {
        return Profile::findById($id);
    }

    /**
     * Gives the profile with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Profile
    {
        return Profile::query()->withId($id)->firstOrFail();
    }

    /**
     * Every profile, newest number first, for a list page to page.
     *
     * @return Builder<Profile>
     */
    public function listQuery(): Builder
    {
        return Profile::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a profile for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateProfileData $data): ProfileResource
    {
        return $this->commands->dispatch(new CreateProfileCommand($actor->getKey(), $data));
    }

    /**
     * Updates the profile and gives back its resource.
     */
    public function update(Actor $actor, string $profileId, UpdateProfileData $data): ProfileResource
    {
        return $this->commands->dispatch(new UpdateProfileCommand($actor->getKey(), $profileId, $data));
    }

    /**
     * Deletes the profile.
     */
    public function delete(Actor $actor, string $profileId): void
    {
        $this->commands->dispatch(new DeleteProfileCommand($actor->getKey(), $profileId));
    }
}

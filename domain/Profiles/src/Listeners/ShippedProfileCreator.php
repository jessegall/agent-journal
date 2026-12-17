<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Events\UserCreated;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;

/**
 * Creates the profiles the journal ships, Default, Reviewer and Researcher, when the first user of an installation is
 * created; an installation that has profiles keeps them.
 */
final readonly class ShippedProfileCreator
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Creates the shipped profiles for an installation without any.
     */
    public function handle(UserCreated $event): void
    {
        if (Profile::query()->offered()->exists()) {
            return;
        }

        $this->current->actingAs($event->userId, $this->createProfiles(...));
    }

    /**
     * Creates each profile the journal ships as the acting user.
     */
    private function createProfiles(): void
    {
        foreach (self::shipped($this->providers->all()[0]) as $profile) {
            $this->commands->dispatch(new CreateProfileCommand($profile));
        }
    }

    /**
     * The profiles the journal ships on the provider's program, the coordinator first.
     *
     * @param  AccountProvider  $provider
     * @return list<CreateProfileData>
     */
    private static function shipped(AccountProvider $provider): array
    {
        return [
            CreateProfileData::from([
                'name' => Profile::DEFAULT_NAME,
                'program' => $provider->key(),
                'model' => $provider->strongModel()->key(),
                'brief' => __('profiles.listeners.shipped_creator.main_agent_brief'),
                'isMainAgent' => true,
            ]),
            CreateProfileData::from([
                'name' => 'Reviewer',
                'program' => $provider->key(),
                'model' => $provider->strongModel()->key(),
                'brief' => __('profiles.listeners.shipped_creator.shipped.brief.review_the_change'),
            ]),
            CreateProfileData::from([
                'name' => 'Researcher',
                'program' => $provider->key(),
                'model' => $provider->everydayModel()->key(),
                'brief' => __('profiles.listeners.shipped_creator.shipped.brief.find_out_what'),
            ]),
        ];
    }
}

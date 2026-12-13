<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\Model;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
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
    public function __construct(private CurrentActor $current, private CommandBus $commands) {}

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
        foreach (self::shipped() as $profile) {
            $this->commands->dispatch(new CreateProfileCommand($profile));
        }
    }

    /**
     * The profiles the journal ships, the coordinator first.
     *
     * @return list<CreateProfileData>
     */
    private static function shipped(): array
    {
        return [
            CreateProfileData::from([
                'name' => Profile::DEFAULT_NAME,
                'program' => ClaudeAccountProvider::KEY,
                'model' => Model::Opus->value,
                'brief' => __('profiles.listeners.shipped_creator.main_agent_brief'),
                'isMainAgent' => true,
            ]),
            CreateProfileData::from([
                'name' => 'Reviewer',
                'program' => ClaudeAccountProvider::KEY,
                'model' => Model::Opus->value,
                'brief' => __('profiles.listeners.shipped_creator.shipped.brief.review_the_change'),
            ]),
            CreateProfileData::from([
                'name' => 'Researcher',
                'program' => ClaudeAccountProvider::KEY,
                'model' => Model::Sonnet->value,
                'brief' => __('profiles.listeners.shipped_creator.shipped.brief.find_out_what'),
            ]),
        ];
    }
}

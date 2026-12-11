<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Engine\Actors\KeyedActor;
use App\Events\UserCreated;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesStore;

/**
 * Creates the profiles the journal ships, Default, Reviewer and Researcher, when the first user of an installation is
 * created; an installation that has profiles keeps them.
 */
final readonly class CreateShippedProfiles
{
    public function __construct(private ProfilesStore $profiles) {}

    /**
     * Creates the shipped profiles for an installation without any.
     */
    public function handle(UserCreated $event): void
    {
        if ($this->profiles->listQuery()->exists()) {
            return;
        }

        $user = new KeyedActor($event->userId);

        foreach (self::shipped() as $profile) {
            $this->profiles->create($user, $profile);
        }
    }

    /**
     * The profiles the journal ships, the default first.
     *
     * @return list<CreateProfileData>
     */
    private static function shipped(): array
    {
        return [
            new CreateProfileData(ProfilesStore::DEFAULT_PROFILE, 'claude', 'sonnet', 'Do the work you are asked to do, with every tool of the journal.'),
            new CreateProfileData('Reviewer', 'claude', 'opus', 'Review the change you are given and report what is wrong, with the file and the line.'),
            new CreateProfileData('Researcher', 'claude', 'sonnet', 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.'),
        ];
    }
}

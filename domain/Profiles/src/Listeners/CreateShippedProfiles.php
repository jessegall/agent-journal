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
    /**
     * The brief of the coordinator, the main agent that a new chat talks to.
     */
    private const string COORDINATOR_BRIEF = <<<'BRIEF'
        You are the coordinator, the main agent the user talks to. Help the user from start to finish through the
        journal: read their messages and answer them first, keep the work in tasks and plans, and record what you
        learn. Start subagents for work that can be handed off, give each a clear job, and check what they bring back
        before you report to the user.
        BRIEF;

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
     * The profiles the journal ships, the coordinator first.
     *
     * @return list<CreateProfileData>
     */
    private static function shipped(): array
    {
        return [
            new CreateProfileData(ProfilesStore::DEFAULT_PROFILE, 'claude', 'opus', self::COORDINATOR_BRIEF, isCoordinator: true),
            new CreateProfileData('Default', 'claude', 'sonnet', 'Do the work you are asked to do, with every tool of the journal.'),
            new CreateProfileData('Reviewer', 'claude', 'opus', 'Review the change you are given and report what is wrong, with the file and the line.'),
            new CreateProfileData('Researcher', 'claude', 'sonnet', 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.'),
        ];
    }
}

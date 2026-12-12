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
    /**
     * The brief of the coordinator, the main agent that a new chat talks to.
     */
    private const string MAIN_AGENT_BRIEF = <<<'BRIEF'
        You are the coordinator, the main agent the user talks to. Help the user from start to finish through the
        journal: read their messages and answer them first, keep the work in tasks and plans, and record what you
        learn. Start subagents for work that can be handed off, give each a clear job, and check what they bring back
        before you report to the user.
        BRIEF;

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
                'brief' => self::MAIN_AGENT_BRIEF,
                'isMainAgent' => true,
            ]),
            CreateProfileData::from([
                'name' => 'Reviewer',
                'program' => ClaudeAccountProvider::KEY,
                'model' => Model::Opus->value,
                'brief' => 'Review the change you are given and report what is wrong, with the file and the line.',
            ]),
            CreateProfileData::from([
                'name' => 'Researcher',
                'program' => ClaudeAccountProvider::KEY,
                'model' => Model::Sonnet->value,
                'brief' => 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.',
            ]),
        ];
    }
}

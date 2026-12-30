<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\AgentProfileReader;
use Override;

/**
 * The brief of the profile an agent is on, the last of the journal's text; none for an agent on no profile or with an
 * empty brief. The brief of the main agent is for the one the user talks to: an agent that was handed work gets none.
 */
final readonly class ProfileBriefSource implements InstructionSource
{
    public function __construct(private AgentsApi $agents, private AgentProfileReader $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        foreach ($this->profiles->profileOf($actor->actorId()) as $profile) {
            if ($profile->is_main_agent && $this->wasHandedWork($actor)) {
                return [];
            }

            return iterator_to_array(self::briefOf($profile->asResource()), false);
        }

        return [];
    }

    /**
     * The profile's brief as a piece of instructions; none while it is empty.
     *
     * @param  ProfileResource  $profile
     * @return Option<Instruction>
     */
    public static function briefOf(ProfileResource $profile): Option
    {
        $isEmpty = Option::fromValue(trim($profile->brief))->isEmpty();

        if ($isEmpty) {
            return None::create();
        }

        $brief = new Instruction('profile', InstructionSection::Brief, $profile->brief, $profile->textActorId);

        return new Some($brief);
    }

    /**
     * Whether another agent gave the actor its work.
     */
    private function wasHandedWork(Actor $actor): bool
    {
        return $this->agents->findAssignments(AssignmentFilters::handedTo($actor->actorId()))->isNotEmpty();
    }
}

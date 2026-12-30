<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\RunningJobs;
use App\Engine\Actors\SignedInUserReader;
use App\Engine\Bus\CauseChain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plans\Exceptions\PlanRefused;
use Illuminate\Http\Request;

/**
 * Reads the user who decides about an approval themselves, which an agent, a job and an automation never are.
 */
final readonly class ApproverReader
{
    public function __construct(
        private SignedInUserReader $signedIn,
        private CurrentActor $current,
        private RunningJobs $jobs,
        private CauseChain $causes,
        private Request $request,
    ) {}

    /**
     * The signed-in user who acts by their own action.
     *
     * @return Actor
     *
     * @throws PlanRefused when anyone or anything else acts
     */
    public function user(): Actor
    {
        foreach ($this->signedInUser() as $user) {
            return $user;
        }

        throw PlanRefused::onlyUsersDecide();
    }

    /**
     * The signed-in user who acts by their own action; none for a job, an automation and a request that only reads.
     *
     * @return Option<Actor>
     */
    public function signedInUser(): Option
    {
        if ($this->isJournalAtWork() || $this->isOnlyReading() || $this->signedIn->actingId()->isEmpty()) {
            return new None();
        }

        return new Some($this->current->actor());
    }

    /**
     * Refuses whoever takes a yes back but a user, a job or an automation: taking it back only removes power.
     *
     * @throws PlanRefused
     */
    public function assertMayTakeBack(): void
    {
        if (! $this->isJournalAtWork() && $this->signedInUser()->isEmpty()) {
            throw PlanRefused::onlyUsersTakeBack();
        }
    }

    /**
     * Whether a job or an automation does this.
     */
    private function isJournalAtWork(): bool
    {
        return $this->jobs->isRunning() || $this->causes->current()->isDefined();
    }

    /**
     * Whether this is a page being opened, which a link on another site can do too.
     */
    private function isOnlyReading(): bool
    {
        return $this->request->route() !== null && $this->request->isMethodSafe();
    }
}

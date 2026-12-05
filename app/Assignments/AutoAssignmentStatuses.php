<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssignedWorkQuery;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Enums\AutoAssignmentStatus;
use App\Assignments\Exceptions\AssignmentCandidatesTooLarge;
use App\Assignments\Exceptions\AssignmentCandidatesUnavailable;
use App\Assignments\Exceptions\AssignmentTypeUnavailable;
use App\Domains\Contracts\DomainAvailability;
use App\Records\Models\AutoAssignment;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AutoAssignmentFact;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Exceptions\CannotCreateData;

/**
 * Works out where a stored auto-assignment stands now, in order: unreadable, its domain off, off, its actor inactive,
 * its candidates giving nothing or too large, then over its size, full or ready. Held count and room are shown only to a
 * reader allowed to see totals; a count that fails is an error, never 0.
 */
final readonly class AutoAssignmentStatuses
{
    public function __construct(
        private CurrentActor $actors,
        private AutoAssignmentAccess $access,
        private AssignmentProviders $providers,
        private DomainAvailability $domains,
        private AssignedWorkQuery $work,
        private AssignmentCapacity $capacity,
    ) {}

    public function of(AutoAssignment $record): AutoAssignmentView
    {
        try {
            $fact = $record->toFact();

            $owners = [
                $this->providers->recordOwner($fact->key->assignableType),
                $this->providers->candidatesOwner($fact->candidates->type),
            ];
        } catch (CannotCreateData|AssignmentTypeUnavailable) {
            return AutoAssignmentView::unreadable($record->enabled, $record->configuration_revision);
        }

        if (! array_all($owners, fn (string $owner) => $this->domains->isEnabled($owner))) {
            return $this->status($fact, AutoAssignmentStatus::DomainUnavailable, None::create(), None::create());
        }

        $candidates = Some::create($this->describe($fact));

        if (! $fact->isEnabled) {
            return $this->status($fact, AutoAssignmentStatus::Off, $candidates, None::create());
        }

        return $this->ofActiveFact($fact, $candidates);
    }

    /**
     * @param  Option<CandidatesDescription>  $candidates
     */
    private function ofActiveFact(AutoAssignmentFact $fact, Option $candidates): AutoAssignmentView
    {
        $actor = $fact->key->actor;

        if (! $this->providers->activity($actor->type)->canTakeWork($actor)) {
            return $this->status($fact, AutoAssignmentStatus::Inactive, $candidates, None::create());
        }

        try {
            $this->providers->candidatesFactory($fact->candidates->type)->open($fact->candidates, $actor);
        } catch (AssignmentCandidatesUnavailable) {
            return $this->status($fact, AutoAssignmentStatus::CandidatesUnavailable, $candidates, None::create());
        } catch (AssignmentCandidatesTooLarge) {
            return $this->status($fact, AutoAssignmentStatus::TooLarge, $candidates, None::create());
        }

        $held = $this->work->count($fact->key->assignableType, AssigneeIdentity::ofActorReference($actor));
        $capacity = min($fact->size, max(0, $this->capacity->available($fact, $held)));

        $totals = $this->totals($actor, $held, $capacity);

        $state = match (true) {
            $held > $fact->size => AutoAssignmentStatus::OverCapacity,
            $capacity === 0 => AutoAssignmentStatus::Full,
            default => AutoAssignmentStatus::Ready,
        };

        return $this->status($fact, $state, $candidates, $totals);
    }

    private function describe(AutoAssignmentFact $fact): CandidatesDescription
    {
        return $this->providers->candidatesFactory($fact->candidates->type)
            ->describe($fact->candidates, $fact->key->actor);
    }

    /**
     * @param  Option<CandidatesDescription>  $candidates
     * @param  Option<AssignmentTotals>  $totals
     */
    private function status(
        AutoAssignmentFact $fact,
        AutoAssignmentStatus $status,
        Option $candidates,
        Option $totals,
    ): AutoAssignmentView {
        $size = Some::create($fact->size);
        $lastAssignedAt = Option::fromValue($fact->lastServedAt);

        return new AutoAssignmentView(
            $fact->isEnabled,
            $status,
            $fact->revision,
            $candidates,
            $size,
            $totals,
            $lastAssignedAt,
        );
    }

    /**
     * @return None|Some<AssignmentTotals>
     */
    private function totals(ActorReference $actor, int $held, int $capacity): None|Some
    {
        if (! $this->access->canReadTotals($this->actors->actor(), $actor)) {
            return None::create();
        }

        return Some::create(new AssignmentTotals($held, $capacity));
    }
}

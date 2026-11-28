<?php

declare(strict_types=1);

namespace App\Asks;

use App\Asks\Enums\UnansweredReason;
use App\Asks\Exceptions\SupervisorRouteRefused;
use App\Assignments\Contracts\JournalAssignmentWriter;
use App\Models\Asks\Ask;
use App\Models\Asks\AskLevel;
use App\Models\Records\AssignmentRecord;
use App\Values\SupervisorTarget;
use Carbon\CarbonImmutable;

/**
 * Moves a due ask one level up its holder's supervisor chain in one transaction: the assignment is released, its level
 * closes and the ask goes to the next supervisor. An expired ask, or one with no higher owner or that would return to
 * an actor it passed, closes unanswered.
 */
final readonly class AskEscalation
{
    public function __construct(
        private SupervisorDefinitions $routes,
        private SupervisorRecipients $recipients,
        private AskRouter $router,
        private JournalAssignmentWriter $assignments,
        private AskAttention $attention,
    ) {}

    public function advance(Ask $ask, AskLevel $level, CarbonImmutable $now): void
    {
        if ($ask->hasOutlived($now)) {
            $this->closeUnanswered($ask, UnansweredReason::TotalExpiry);

            return;
        }

        if (! $level->isHeldByAgent()) {
            $this->closeUnanswered($ask, UnansweredReason::RootTimeout);

            return;
        }

        $next = $this->nextTarget($ask, $level);
        $recipient = $this->recipients->resolve($next);

        if ($recipient->isEmpty()) {
            $this->closeUnanswered($ask, UnansweredReason::NoOwner);

            return;
        }

        if (AskLevel::hasHeld($ask, $recipient->get())) {
            $this->closeUnanswered($ask, UnansweredReason::Cycle);

            return;
        }

        $held = AssignmentRecord::query()->forRecord($ask->assignmentIdentity())->firstOrFail()->toAssignment;
        $this->router->reroute($ask, $next, $held->reference);
        $this->attention->offerNext($level->actor());
    }

    /**
     * The supervisor the holder's profile names for the ask's type; a holder that retired or left has none of its
     * own, so the ask goes to the owner.
     */
    private function nextTarget(Ask $ask, AskLevel $level): SupervisorTarget
    {
        try {
            return $this->routes->routeFor($level->actor(), $ask->type_key)->target;
        } catch (SupervisorRouteRefused) {
            return new SupervisorTarget();
        }
    }

    private function closeUnanswered(Ask $ask, UnansweredReason $reason): void
    {
        $this->assignments->releaseForJournal($ask->assignmentIdentity());
        $ask->closeUnanswered($reason);
    }
}

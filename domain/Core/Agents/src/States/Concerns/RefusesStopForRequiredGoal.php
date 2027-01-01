<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Events\RequiredStopRefused;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\States\GivenWorkState;
use Generator;

/**
 * Refuses a stop for the message of a state while its duty is the one that leads.
 */
trait RefusesStopForRequiredGoal
{
    /**
     * The refusal that names the duty, counted once the agent is shown it; nothing while another duty leads.
     *
     * @param  RequiredGoals  $required
     * @param  RequiredGoalWriter  $writer
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    private function refuseStopFor(
        RequiredGoals $required,
        RequiredGoalWriter $writer,
        string $inboxId,
        string $messageId,
        HookCall $call,
    ): Generator {
        $stop = $required->atStop($this->actorId, $call);

        if (! $stop->isLedBy($inboxId, $messageId)) {
            return;
        }

        // A brief and its reply are one duty, which the state of the given work refuses for.
        if ($stop->items[0]->action->is(RequiredAction::Report) && ! $this instanceof GivenWorkState) {
            return;
        }

        foreach ($writer->subjectOf($stop->items[0]) as $subject) {
            $refusal = StateResponse::deny($writer->beforeStop($subject));
            $actorId = $this->actorId;

            yield $refusal;
            yield new OnDelivery(static fn (): array => [new RequiredStopRefused($actorId)], new Some($refusal));
        }
    }
}

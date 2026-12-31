<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordProviderBusy\RecordProviderBusyCommand;
use App\Engine\Drivers\Accounts\Data\RecordProviderBusyData;
use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\ProviderBusy;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Drivers\ProviderPatience;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\HeldTurns;
use App\Engine\Sessions\SessionSettings;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\MoveBusyTurn\MoveBusyTurnCommand;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Dto\TurnInInbox;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Exceptions\NoProviderAnswers;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Sleep;

/**
 * Runs a turn until a provider answers it: again within seconds, and then on another model or account. The choice of the
 * agent itself stays, so its next turn starts there.
 */
final readonly class PatientTurnRunner
{
    /**
     * How long it waits before it tries the same model again, in seconds.
     */
    private const int RETRY_SECONDS = 2;

    public function __construct(
        private SessionRunner $sessions,
        private BusyTurnChoices $choices,
        private StartRecorder $starts,
        private CommandBus $commands,
        private HeldTurns $held,
    ) {}

    /**
     * The reply of the turn, from the first model that answers.
     *
     * @param  Actor  $actor
     * @param  TurnInInbox  $turn
     * @param  SessionSettings  $settings
     * @param  PromptDelivery  $delivery  told of the first try
     * @param  PromptDelivery  $repeated  told of each later one, whose prompt the agent has already
     * @return Option<TurnReply>
     *
     * @throws NoProviderAnswers when nothing is left to go on with
     */
    public function request(
        Actor $actor,
        TurnInInbox $turn,
        SessionSettings $settings,
        PromptDelivery $delivery,
        PromptDelivery $repeated,
    ): Option {
        $seconds = $turn->isAgain ? ProviderPatience::SECONDS_ELSEWHERE : ProviderPatience::SECONDS;

        try {
            return $this->replyOn(
                $actor,
                $turn,
                $settings,
                $delivery,
                $repeated,
                $seconds,
            );
        } catch (ProviderBusy) {
            return $this->replyElsewhere($actor, $turn, $settings, $repeated);
        } finally {
            $this->held->remove($turn->actorId);
        }
    }

    /**
     * The reply on the first of the other models and accounts that answers.
     *
     * @param  Actor  $actor
     * @param  TurnInInbox  $turn
     * @param  SessionSettings  $own
     * @param  PromptDelivery  $delivery
     * @return Option<TurnReply>
     *
     * @throws NoProviderAnswers
     */
    private function replyElsewhere(
        Actor $actor,
        TurnInInbox $turn,
        SessionSettings $own,
        PromptDelivery $delivery,
    ): Option {
        $agent = Agent::query()->forActorId($turn->actorId)->firstOrFail();
        $previous = $own;

        foreach ($this->choices->of($agent->asResource(), $own) as $next) {
            $data = new MoveBusyTurnData(
                $turn->inboxId,
                UsedChoiceData::ofSettings($previous),
                UsedChoiceData::ofSettings($next),
                $turn->firstMessageId(),
            );

            // Only the first round says where it goes on: a later one would repeat the same lines each half minute.
            if (! $turn->isAgain) {
                $this->commands->dispatch(new MoveBusyTurnCommand($agent->id, $data));
            }

            try {
                return $this->replyOn(
                    $actor,
                    $turn,
                    $next,
                    $delivery,
                    $delivery,
                    ProviderPatience::SECONDS_ELSEWHERE,
                );
            } catch (ProviderBusy) {
                $previous = $next;
            } catch (TurnFailed $failed) {
                // A model or account the turn was not made for may refuse it, such as one the subscription leaves out.
                if ($failed->hasWorked) {
                    throw $failed;
                }

                report($failed);

                $previous = $next;
            }
        }

        $this->starts->waitForProvider($turn->actorId, $turn->inboxId, AgentWaitData::for(AgentWaitReason::AllBusy));

        throw new NoProviderAnswers();
    }

    /**
     * The reply on these settings, tried again within seconds for as long as its provider is given.
     *
     * @param  Actor  $actor
     * @param  TurnInInbox  $turn
     * @param  SessionSettings  $settings
     * @param  PromptDelivery  $delivery
     * @param  PromptDelivery  $repeated
     * @param  int  $seconds
     * @return Option<TurnReply>
     *
     * @throws ProviderBusy
     * @throws TurnFailed when the driver ended the turn as failed
     */
    private function replyOn(
        Actor $actor,
        TurnInInbox $turn,
        SessionSettings $settings,
        PromptDelivery $delivery,
        PromptDelivery $repeated,
        int $seconds,
    ): Option {
        $refusedSince = new None();

        while (true) {
            $patience = $this->patienceOf($turn, $settings, $seconds, $refusedSince);

            try {
                return $this->sessions->request($actor, $settings, $turn->prompt, $delivery->within($patience));
            } catch (ProviderBusy $busy) {
                if ($busy->isPatienceOver) {
                    throw $busy;
                }

                $refusedSince = new Some($busy->since);
                $delivery = $repeated;

                Sleep::for(self::RETRY_SECONDS)->seconds();
            }
        }
    }

    /**
     * How long a try waits, with each wait shown at the start of the agent and on its bar.
     *
     * @param  TurnInInbox  $turn
     * @param  SessionSettings  $settings
     * @param  int  $seconds
     * @param  Option<CarbonImmutable>  $refusedSince
     * @return ProviderPatience
     */
    private function patienceOf(
        TurnInInbox $turn,
        SessionSettings $settings,
        int $seconds,
        Option $refusedSince = new None(),
    ): ProviderPatience {
        return new ProviderPatience(
            function (ProviderTrouble $trouble) use ($turn, $settings): void {
                $wait = self::waitOf(AgentWaitReason::ofTrouble($trouble), $settings);

                $this->held->add($turn->actorId);

                $this->starts->waitForProvider($turn->actorId, $turn->inboxId, $wait);

                // A silent provider is slow to answer, not busy.
                if (! $trouble->is(ProviderTrouble::Silent)) {
                    $this->recordBusy($settings, isBusy: true);
                }
            },
            function (bool $hasWorked) use ($turn, $settings): void {
                $this->held->remove($turn->actorId);

                $this->recordBusy($settings, isBusy: false);

                if ($hasWorked) {
                    $this->starts->finish($turn->actorId, $turn->inboxId);
                } else {
                    $this->starts->reach($turn->actorId, StartStep::ReadPrompt);
                }
            },
            $seconds,
            $refusedSince,
        );
    }

    /**
     * Keeps on the account of the turn whether its provider is busy.
     */
    private function recordBusy(SessionSettings $settings, bool $isBusy): void
    {
        $data = RecordProviderBusyData::new($isBusy);

        $this->commands->dispatch(new RecordProviderBusyCommand($settings->accountId, $data));
    }

    /**
     * The wait with who is busy: the model, or its provider when it is the connection or the silence.
     */
    private static function waitOf(AgentWaitReason $reason, SessionSettings $settings): AgentWaitData
    {
        if ($reason->is(AgentWaitReason::ProviderBusy)) {
            return AgentWaitData::for($reason, new Some($settings->model->label()));
        }

        $provider = new ($settings->driver::provider())();

        return AgentWaitData::for($reason, new Some($provider->mark()->label));
    }
}

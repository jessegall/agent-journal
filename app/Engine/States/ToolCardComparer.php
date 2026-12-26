<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Settings;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Enums\ToolCardOutcome;
use App\Engine\States\Models\ToolCard;
use Illuminate\Support\Facades\Log;

/**
 * Compares the card of an actor with its states, at each tool its agent requests. The states still decide.
 */
final readonly class ToolCardComparer
{
    public function __construct(private Settings $settings, private ToolCardCounter $counter) {}

    /**
     * Whether the call is one to compare: the agent of the run requests a tool while the journal prepares responses.
     */
    public function isDueFor(HookCall $call): bool
    {
        $isToolOfRun = $call->isOf(HookType::ToolRequested) && ! $call->isToolOfAnother();

        return $isToolOfRun && $this->settings->switchOf(ToolCardReader::SETTING);
    }

    /**
     * The card that holds for the call; none when there is none for its run, or it is stale.
     *
     * @param  Actor  $actor
     * @param  HookCall  $call
     * @return Option<ToolCardData>
     */
    public function cardFor(Actor $actor, HookCall $call): Option
    {
        return ToolCard::query()->forActor($actor)->option()
            ->filter(static fn (ToolCard $card): bool => $call->runId->filter($card->holdsFor(...))->isDefined())
            ->map(static fn (ToolCard $card): ToolCardData => $card->card);
    }

    /**
     * Counts whether the card gives the response of the states, and logs where it does not, without any of the texts.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response  that of the states
     * @param  Option<ToolCardData>  $card
     */
    public function compare(HookCall $call, HookResponse $response, Option $card = new None()): void
    {
        $prepared = $card->flatMap(static fn (ToolCardData $data): Option => $data->responseTo($call));

        if ($prepared->isEmpty()) {
            $this->countUnused($card->isDefined());

            return;
        }

        $differences = $prepared->get()->differencesFrom($response);

        if ($differences === []) {
            $this->counter->count(ToolCardOutcome::Same);

            return;
        }

        $this->counter->count(ToolCardOutcome::Different);

        Log::warning('The card of an agent differs from its states.', [
            'hook' => $call->hookId->getOrElse(null),
            'tool' => $call->toolName->getOrElse(null),
            'card' => $prepared->get()->decision->value,
            'states' => $response->decision->value,
            'differences' => $differences,
        ]);
    }

    /**
     * Counts a tool whose response did not come from a card.
     */
    private function countUnused(bool $isLeftToStates): void
    {
        if ($isLeftToStates) {
            $this->counter->count(ToolCardOutcome::LeftToStates);

            return;
        }

        $this->counter->count(ToolCardOutcome::NotReady);
    }
}

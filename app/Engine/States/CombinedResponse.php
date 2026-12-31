<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The response of a whole stack to one hook, put together from what its frames respond, the top one first: the topmost
 * frame that decides says whether the driver goes on, and a refusal brings those of the frames below it along.
 */
final class CombinedResponse
{
    /**
     * The responses the agent is shown.
     *
     * @var list<StateResponse>
     */
    private array $shown = [];

    /**
     * @param  HookDecision  $decision  what was decided before the walk; neutral when nothing was
     */
    public function __construct(private HookDecision $decision = HookDecision::Neutral) {}

    /**
     * Takes the responses of the next frame down. Nothing counts below a frame that allowed, and a stop stands alone.
     *
     * @param  list<StateResponse>  $responses
     */
    public function addFrame(array $responses): void
    {
        if ($this->decision->isOneOf(HookDecision::Allow, HookDecision::Stop)) {
            return;
        }

        $strongest = self::strongestOf($responses);

        if ($strongest->is(HookDecision::Stop)) {
            $stops = array_filter($responses, self::isStop(...));

            $this->decision = $strongest;
            $this->shown = array_slice($stops, 0, 1);

            return;
        }

        if ($this->decision->is(HookDecision::Neutral)) {
            $this->decision = $strongest;
        }

        foreach ($responses as $response) {
            $isCovered = array_any($this->shown, $response->isCoveredBy(...));

            if ($response->decision->is($this->decision) && ! $isCovered) {
                $this->shown[] = $response;
            }
        }
    }

    /**
     * Whether the driver goes on.
     */
    public function decision(): HookDecision
    {
        return $this->decision;
    }

    /**
     * Why the driver does not go on: a single refusal as it is, and more as a numbered list; none when it goes on.
     *
     * @return Option<string>
     */
    public function reason(): Option
    {
        $reasons = $this->shownReasons();

        if ($reasons === []) {
            return new None();
        }

        $lines = $this->lines($reasons);

        if (array_any($this->shown, static fn (StateResponse $response): bool => $response->isAtStop)) {
            $lines[] = __('core.prompts.words_are_kept');
        }

        $text = implode("\n", $lines);

        return new Some($text);
    }

    /**
     * The reasons of the shown responses, in their order, with those of one shared refusal told once at the first.
     *
     * @return list<string>
     */
    private function shownReasons(): array
    {
        $reasons = [];
        $shared = [];

        foreach ($this->shown as $place => $response) {
            foreach ($response->shared as $refusal) {
                $at = $shared[$refusal->text][0] ?? $place;
                $known = $shared[$refusal->text][1] ?? $refusal;

                $shared[$refusal->text] = [$at, $known->joinedWith($refusal)];

                $reasons[$at] = $shared[$refusal->text][1]->told();

                continue 2;
            }

            foreach ($response->reason as $reason) {
                $reasons[$place] = $reason;
            }
        }

        return array_values($reasons);
    }

    /**
     * Whether the agent is shown the response.
     */
    public function shows(StateResponse $response): bool
    {
        return array_any($this->shown, $response->isSameAs(...));
    }

    /**
     * The decision that holds within one frame: a stop over a deny, and a deny over an allow.
     *
     * @param  list<StateResponse>  $responses
     * @return HookDecision
     */
    private static function strongestOf(array $responses): HookDecision
    {
        $strongest = HookDecision::Neutral;

        foreach ($responses as $response) {
            if ($response->decision->rank() > $strongest->rank()) {
                $strongest = $response->decision;
            }
        }

        return $strongest;
    }

    /**
     * Whether the response ends the turn of the driver.
     */
    private static function isStop(StateResponse $response): bool
    {
        return $response->decision->is(HookDecision::Stop);
    }

    /**
     * The reasons as a numbered list below its title.
     *
     * @param  list<string>  $reasons
     * @return list<string>
     */
    private static function listOf(array $reasons): array
    {
        $lines = [__('core.prompts.refusals')];

        foreach ($reasons as $index => $reason) {
            $number = $index + 1;

            $lines[] = "{$number}. {$reason}";
        }

        return $lines;
    }

    /**
     * Whether the driver is refused what it asked.
     */
    public function isDenied(): bool
    {
        return $this->decision->is(HookDecision::Deny);
    }

    /**
     * Whether the driver is refused, by denying it or by stopping its turn.
     */
    public function isRefusal(): bool
    {
        return $this->decision->isRefusal();
    }

    /**
     * The reasons as they are shown, numbered when there are several.
     *
     * @param  list<string>  $reasons
     * @return list<string>
     */
    private function lines(array $reasons): array
    {
        if (count($reasons) === 1) {
            return $reasons;
        }

        return self::listOf($reasons);
    }
}

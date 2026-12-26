<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\ToolRuleType;
use App\Engine\States\WalkResult;

/**
 * The response the rules on a card give, worked out with the classes the states are walked with. The program in Rust has to
 * give the same.
 */
final readonly class CardResponse
{
    /**
     * The response of the card to the call; none when it is left to the states.
     *
     * @param  ToolCardData  $card
     * @param  HookCall  $call
     * @return Option<HookResponse>
     */
    public static function of(ToolCardData $card, HookCall $call): Option
    {
        $result = new WalkResult();

        foreach ($card->frames as $frame) {
            $rules = array_filter($frame->rules, static fn (ToolRuleData $rule): bool => $rule->appliesTo($call));

            if (array_any($rules, self::needsStates(...))) {
                return new None();
            }

            foreach ($rules as $rule) {
                $result->applyRule($rule, $call);
            }

            if ($result->finishFrame()) {
                break;
            }
        }

        return new Some($result->response());
    }

    /**
     * Whether the rule leaves the answer to the states.
     */
    private static function needsStates(ToolRuleData $rule): bool
    {
        return $rule->type->isOneOf(ToolRuleType::LeaveToStates, ToolRuleType::ShellLine);
    }
}

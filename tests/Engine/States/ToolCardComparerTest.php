<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolFrameData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\ToolCardOutcome;
use App\Engine\States\ToolCardComparer;
use App\Engine\States\ToolCardCounter;
use Illuminate\Support\Facades\Log;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(ToolCardComparer::class)]
final class ToolCardComparerTest extends EngineTestCase
{
    public function test_it_counts_how_the_card_did(): void
    {
        $denying = ToolRuleData::deny(ToolConditionData::everyTool(), 'Not now.');
        $asking = ToolRuleData::leaveToStates(ToolConditionData::everyTool());
        $refusal = new HookResponse(HookDecision::Deny, new Some('Not now.'));

        $this->compare($refusal, self::cardOf($denying));
        $this->compare($refusal, self::cardOf($asking));
        $this->compare($refusal, new None());

        $this->assertSame([
            ToolCardOutcome::Same->value => 1,
            ToolCardOutcome::Different->value => 0,
            ToolCardOutcome::LeftToStates->value => 1,
            ToolCardOutcome::NotReady->value => 1,
        ], $this->counts());
    }

    public function test_a_difference_is_logged_by_the_names_of_what_differs_and_never_with_the_text(): void
    {
        Log::spy();

        $card = self::cardOf(ToolRuleData::deny(ToolConditionData::everyTool(), 'A secret plan.'));

        $this->compare(HookResponse::neutral(), $card);

        $this->assertSame(1, $this->counts()[ToolCardOutcome::Different->value]);

        Log::shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $context['differences'] === ['decision', 'reason']
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'secret plan'),
        );
    }

    /**
     * Holds the card beside the answer of the states to a shell command.
     *
     * @param  HookResponse  $response
     * @param  Option<ToolCardData>  $card
     */
    private function compare(HookResponse $response, Option $card): void
    {
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));

        $this->app->make(ToolCardComparer::class)->compare($call, $response, $card);
    }

    /**
     * A card with one frame of the rules.
     *
     * @param  ToolRuleData  ...$rules
     * @return Option<ToolCardData>
     */
    private static function cardOf(ToolRuleData ...$rules): Option
    {
        return new Some(new ToolCardData('run-1', [new ToolFrameData(array_values($rules))]));
    }

    /**
     * How many tools ended each way.
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        $counter = $this->app->make(ToolCardCounter::class);
        $counts = [];

        foreach (ToolCardOutcome::cases() as $outcome) {
            $counts[$outcome->value] = $counter->countOf($outcome);
        }

        return $counts;
    }
}

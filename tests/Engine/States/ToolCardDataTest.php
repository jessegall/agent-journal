<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolFrameData;
use App\Engine\States\Data\ToolRuleData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CardResponse;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolCardData::class)]
final class ToolCardDataTest extends EngineTestCase
{
    public function test_a_card_without_rules_lets_a_tool_through_and_says_nothing(): void
    {
        $response = CardResponse::of(self::cardOf(), self::shellCall())->get();

        $this->assertSame(HookDecision::Neutral, $response->decision);
        $this->assertTrue($response->context->isEmpty());
    }

    public function test_a_frame_that_allows_keeps_the_texts_below_it_and_drops_their_refusals(): void
    {
        $shell = ToolConditionData::ofTypes(ToolType::Shell);

        $response = CardResponse::of(self::cardOf(
            [ToolRuleData::text('one', 'A message waits.')],
            [ToolRuleData::allow($shell)],
            [ToolRuleData::deny($shell, 'No shell.'), ToolRuleData::text('two', 'Half full.')],
        ), self::shellCall())->get();

        $this->assertSame(HookDecision::Allow, $response->decision);
        $this->assertTrue($response->reason->isEmpty());
        $this->assertSame("A message waits.\nHalf full.", $response->context->get());
    }

    public function test_every_refusal_is_shown_and_a_stop_stands_alone(): void
    {
        $everyTool = ToolConditionData::everyTool();
        $refusals = [ToolRuleData::deny($everyTool, 'First.'), ToolRuleData::deny($everyTool, 'Second.')];

        $refused = CardResponse::of(self::cardOf($refusals), self::shellCall())->get();
        $stopped = CardResponse::of(self::cardOf([...$refusals, ToolRuleData::stop('Stopped.')]), self::shellCall())->get();

        $this->assertStringContainsString("1. First.\n2. Second.", $refused->reason->get());
        $this->assertSame(HookDecision::Stop, $stopped->decision);
        $this->assertSame('Stopped.', $stopped->reason->get());
    }

    public function test_a_rule_that_asks_the_states_leaves_the_answer_to_them_also_below_a_refusal(): void
    {
        $asking = [ToolRuleData::leaveToStates(ToolConditionData::ofTypes(ToolType::Shell))];
        $denying = [ToolRuleData::deny(ToolConditionData::everyTool(), 'No.')];

        $this->assertTrue(CardResponse::of(self::cardOf($asking, $denying), self::shellCall())->isEmpty());
        $this->assertTrue(CardResponse::of(self::cardOf($denying, $asking), self::shellCall())->isEmpty());
    }

    public function test_a_stored_card_reads_back_the_same(): void
    {
        $card = self::cardOf([ToolRuleData::text('one', 'A message waits.')], [ToolRuleData::stop('Stopped.')]);

        $stored = json_decode($card->toJson(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame($card->toArray(), ToolCardData::from($stored)->toArray());
    }

    /**
     * A card of the frames, the top one first.
     *
     * @param  list<ToolRuleData>  ...$frames
     * @return ToolCardData
     */
    private static function cardOf(array ...$frames): ToolCardData
    {
        return new ToolCardData('run-1', array_map(
            static fn (array $rules): ToolFrameData => new ToolFrameData($rules),
            array_values($frames),
        ));
    }

    /**
     * A request to run a shell command.
     */
    private static function shellCall(): HookCall
    {
        return new HookCall('PreToolUse', [], ToolType::Shell);
    }
}

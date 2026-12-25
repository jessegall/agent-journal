<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\States\ReplyDuringTurnState;
use Domain\Core\Agents\Tests\Support\OwesReplies;
use Domain\Core\Inboxes\Enums\Reaction;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ReplyDuringTurnState::class)]
final class ReplyDuringTurnStateTest extends EngineTestCase
{
    use OwesReplies;

    public function test_a_message_during_the_turn_is_answered_within_the_allowed_tool_uses(): void
    {
        $this->startTurn();

        $messageId = $this->write();

        $announced = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');
        $lines = [];

        foreach (range($this->limit() - 1, 0) as $left) {
            $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);

            $lines[$left] = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');
        }

        $this->assertStringContainsString($messageId, $announced);
        $this->assertStringContainsString("within {$this->limit()} tool uses", $announced);
        $this->assertSame([2, 1, 0], array_keys(array_filter($lines)));
        $this->assertStringContainsString('1 tool uses left', $lines[1]);
        $this->assertSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
    }

    public function test_reading_and_the_tools_of_the_journal_pass_while_an_answer_is_due(): void
    {
        $this->startTurn();
        $this->write();
        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->decisionsOfToolUses($this->limit());

        $this->assertSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Read)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Journal)->decision);
    }

    public function test_only_the_newest_of_several_messages_is_told_of(): void
    {
        $this->startTurn();

        $firstId = $this->write();
        $newestId = $this->write();

        $lines = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString("repliesToMessage {$newestId}", $lines);
        $this->assertStringNotContainsString("repliesToMessage {$firstId}", $lines);
    }

    public function test_one_answer_to_the_newest_message_releases_the_tools(): void
    {
        $this->startTurn();
        $this->write();

        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->decisionsOfToolUses($this->limit());
        $this->answer($newestId);

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    public function test_of_several_messages_only_the_newest_holds_the_stop_and_one_reaction_to_it_covers_them_all(): void
    {
        $this->startTurn();

        $this->write();

        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $refusal = $this->listen(HookType::StopRequested, ToolType::Other)->reason->getOrElse('');

        $this->assertStringContainsString($newestId, $refusal);

        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $newestId, Reaction::ThumbsUp),
        );

        $this->listen(HookType::ToolFinished, ToolType::Journal);

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_message_that_an_answer_to_a_later_one_covered_is_named_once(): void
    {
        $this->startTurn();

        $lostId = $this->write();
        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');
        $after = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString($lostId, $told);
        $this->assertStringNotContainsString($newestId, $told);
        $this->assertStringNotContainsString($lostId, $after);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_covered_message_the_agent_opened_itself_is_not_named(): void
    {
        $this->startTurn();

        $openedId = $this->write();
        $newestId = $this->write();

        $this->read($openedId);
        $this->listen(HookType::ToolFinished, ToolType::Journal, ['tool_input' => ['message' => $openedId]]);
        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');

        $this->assertStringNotContainsString($openedId, $told);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_covered_message_that_came_with_the_prompt_is_not_named(): void
    {
        $givenId = $this->write();

        $this->startTurn();
        $this->listen(HookType::PromptSubmitted, ToolType::Other);
        $this->read($givenId);
        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');

        $this->assertStringNotContainsString($givenId, $told);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_message_that_was_answered_itself_is_not_named_again(): void
    {
        $this->startTurn();

        $firstId = $this->write();
        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($firstId);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');

        $this->assertStringNotContainsString($firstId, $told);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_an_answer_to_an_earlier_message_leaves_the_newest_one_owed(): void
    {
        $this->startTurn();

        $firstId = $this->write();

        $this->write();
        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($firstId);

        $this->assertSame(1, $this->owedCountOf($this->agent));
    }

    public function test_a_subagent_of_the_agent_gets_no_message_and_is_not_counted_or_held(): void
    {
        $this->startTurn();

        $messageId = $this->write();
        $subagent = ['agent_id' => 'a63b'];

        $toSubagent = $this->listen(HookType::ToolFinished, ToolType::Shell, $subagent);
        $toAgent = $this->listen(HookType::ToolFinished, ToolType::Shell);

        foreach (range(1, $this->limit() + 1) as $use) {
            $ofSubagent = $this->listen(HookType::ToolRequested, ToolType::Shell, $subagent);

            $this->assertNotSame(
                HookDecision::Deny,
                $ofSubagent->decision,
                "Tool use {$use} of the subagent was refused.",
            );
        }

        $this->assertStringNotContainsString($messageId, $toSubagent->context->getOrElse(''));
        $this->assertStringContainsString($messageId, $toAgent->context->getOrElse(''));
        $this->assertNotContains(HookDecision::Deny, $this->decisionsOfToolUses($this->limit()));
        $this->assertSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
        $this->assertNotSame(
            HookDecision::Deny,
            $this->listen(HookType::ToolRequested, ToolType::Shell, $subagent)->decision,
        );
    }

    public function test_the_agent_stops_only_after_it_answered(): void
    {
        $this->startTurn();

        $messageId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $refused = $this->listen(HookType::StopRequested, ToolType::Other);

        $this->answer($messageId);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString($messageId, $refused->reason->get());
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    #[TestWith(['Ducks love a slow river.', false])]
    #[TestWith(['Done.', true])]
    #[TestWith(['', true])]
    public function test_what_the_agent_writes_right_after_a_stop_gave_it_the_message_is_the_answer(
        string $words,
        bool $isRefused,
    ): void {
        $this->startTurn();
        $this->write();

        $given = $this->listen(HookType::StopRequested, ToolType::Other);
        $next = $this->listen(HookType::StopRequested, ToolType::Other, ['last_assistant_message' => $words]);

        $this->assertSame(HookDecision::Deny, $given->decision);
        $this->assertSame($isRefused, $next->decision->is(HookDecision::Deny));
    }

    public function test_an_answer_owed_during_a_turn_goes_on_after_the_split_of_its_state(): void
    {
        $file = '2027_01_13_140000_keep_an_answer_owed_during_a_turn_apart.php';
        $migration = require base_path("domain/Core/Agents/database/migrations/{$file}");

        $this->startTurn();
        $this->write();
        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $migration->down();
        $before = $this->owedTypes();
        $migration->up();

        $this->assertSame(['agents.reply_to_message'], $before);
        $this->assertSame(['agents.reply_during_turn'], $this->owedTypes());
        $this->assertContains(HookDecision::Deny, $this->decisionsOfToolUses($this->limit() + 1));
    }

    /**
     * The type of each answer the agent owes.
     *
     * @return list<string>
     */
    private function owedTypes(): array
    {
        return ActorFrame::query()
            ->forActor($this->agent->actorId())
            ->forTypes(['agents.reply_to_message', 'agents.reply_during_turn'])
            ->toBase()
            ->pluck('type')
            ->all();
    }
}

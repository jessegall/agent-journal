<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunDeliveries;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Listeners\ForgetClosingText;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetClosingText::class)]
final class ForgetClosingTextTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The sample closing words.
     */
    private const string WORDS = 'I replied in the journal.';

    /**
     * @param  list<ToolType>  $toolsAfterReply
     * @param  HookDecision  $decision
     * @param  list<string>  $left
     */
    #[TestWith([[ToolType::Journal, ToolType::Skill], HookDecision::Deny, ['I look once more.']])]
    #[TestWith([[ToolType::Journal, ToolType::Read], HookDecision::Deny, ['I look once more.', self::WORDS]])]
    #[TestWith([[ToolType::Journal, ToolType::Shell], HookDecision::Deny, ['I look once more.', self::WORDS]])]
    #[TestWith([[], HookDecision::Neutral, ['I look once more.', self::WORDS]])]
    public function test_only_the_words_of_a_refused_stop_right_after_an_answer_are_let_go(
        array $toolsAfterReply,
        HookDecision $decision,
        array $left,
    ): void {
        $texts = $this->app->make(RunTextLog::class);
        $run = $this->startedRun();
        $reply = $this->record($run, 'PreToolUse', [], ToolType::Journal, 'mcp__journal__messages_create');

        $this->asActor($run->actor_id, fn () => $this->app->make(RunDeliveries::class)->record($reply, $run->subject));

        foreach ($toolsAfterReply as $type) {
            $this->record($run, 'PreToolUse', [], $type, 'a-tool');
        }

        $texts->add($run->origin(), RunTextPieceData::new('look', 0, 'I look once more.'));
        $texts->add($run->origin(), RunTextPieceData::new('close', 0, self::WORDS));

        $stop = ['last_assistant_message' => self::WORDS];
        $this->record($run, 'Stop', $stop, ToolType::Other, decision: $decision);

        $this->assertSame($left, $texts->textsOf($run->origin()));
    }

    /**
     * A turn of an agent in an inbox, which the request acts in.
     */
    private function startedRun(): DriverRun
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->agentActor()->actorId(),
            InboxSubject::of('01JAAAAAAAAAAAAAAAAAAAAAAA'),
            DriverRun::hashOf('token'),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        $this->app->make(CurrentRun::class)->enter($run);

        return DriverRun::query()->findOrFail($run->id);
    }

    /**
     * Records a hook call of the run with its answer, and gives its id.
     *
     * @param  DriverRun  $run
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  ToolType  $type
     * @param  string  $tool
     * @param  HookDecision  $decision
     * @return string
     */
    private function record(
        DriverRun $run,
        string $event,
        array $payload,
        ToolType $type,
        string $tool = '',
        HookDecision $decision = HookDecision::Neutral,
    ): string {
        $toolName = $tool === '' ? new None() : new Some($tool);
        $reason = $decision->isRefusal() ? new Some('Keep a memory first.') : new None();
        $call = new HookCall($event, $payload, $type, toolName: $toolName);

        return $this->dispatch(new RecordHookCallCommand($run->id, $call, new HookResponse($decision, $reason)))->id;
    }
}

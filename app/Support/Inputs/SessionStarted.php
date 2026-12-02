<?php

declare(strict_types=1);

namespace App\Support\Inputs;

use App\Agents\Contracts\RunningTools;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\AnswerType;
use App\Drivers\Inputs\Data\SessionStartDetails;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\Contracts\AnswerPart;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\Decisions\Decision;
use App\Support\Inputs\Contracts\HookInput;
use App\Support\Inputs\Data\HookIdentity;
use Generator;
use PhpOption\Option;
use PhpOption\Some;

final readonly class SessionStarted implements HookInput
{
    public function __construct(
        public HookIdentity $hook,
        public SessionStartDetails $start,
    ) {}

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    public function methodName(): string
    {
        return 'onSessionStarted';
    }

    public function accepts(AnswerType $type): bool
    {
        return $type->fitsEveryHook();
    }

    /**
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>
     */
    public function answerBy(HookHandler $state): AnswerPart|Command|Event|AgentState|Generator
    {
        return $state->onSessionStarted($this);
    }

    public function leavesAgentIdle(AnswerType $type): bool
    {
        return false;
    }

    public function contextStart(): Option
    {
        return Some::create($this->start->source);
    }

    public function recordTool(RunningTools $tools, StackTarget $target, Decision $decision): void
    {
        $tools->cleared($target);
    }
}

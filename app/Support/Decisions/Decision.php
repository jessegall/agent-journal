<?php

declare(strict_types=1);

namespace App\Support\Decisions;

use App\Agents\Data\AgentText;
use App\Drivers\Hooks\Enums\AnswerType;
use App\States\Decisions\Contracts\AnswerPart;
use App\Support\Decisions\Contracts\Answer;
use App\Support\Decisions\Enums\SimpleAnswer;
use App\Support\Decisions\Exceptions\NoRefusalReason;
use App\Support\Decisions\Exceptions\NoReplacementLine;

/**
 * A state's decision on one hook: a deny, a rewrite, or a delegate that hands the hook to the state below. The allow
 * is what its caller answers when no state decided.
 */
final readonly class Decision implements AnswerPart
{
    private function __construct(public Answer $answer) {}

    /**
     * What the walk answers when every state passed: only the caller answers it, never a state.
     */
    public static function allow(): self
    {
        return new self(SimpleAnswer::Allow);
    }

    /**
     * Not this state's to decide: the state below is asked. A state that decides in one path answers this in the
     * others, never null.
     */
    public static function delegate(): self
    {
        return new self(SimpleAnswer::Delegate);
    }

    public static function deny(AgentText|string $reason): self
    {
        return new self(new Refused(new Reason(AgentText::ofKeyOrText($reason))));
    }

    public static function rewrite(string $line): self
    {
        return new self(new Rewritten($line));
    }

    /**
     * The shell line a rewrite runs instead of the one the agent wrote.
     */
    public function replacementLine(): string
    {
        if (! $this->answer instanceof Rewritten) {
            throw NoReplacementLine::forAnswer($this->answerType()->value);
        }

        return $this->answer->line;
    }

    /**
     * The reason a denial or a held stop gives the agent.
     */
    public function refusalReason(): AgentText
    {
        if (! $this->answer instanceof Refused) {
            throw NoRefusalReason::forAnswer($this->answerType()->value);
        }

        return $this->answer->reason()->text;
    }

    public function answerType(): AnswerType
    {
        return $this->answer->type();
    }
}

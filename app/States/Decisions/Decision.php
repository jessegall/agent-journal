<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\Agents\Data\AgentText;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\Contracts\Reply;
use App\States\Decisions\Contracts\ReplyPart;
use App\States\Decisions\Enums\SimpleReply;
use App\States\Decisions\Exceptions\NoRefusalReason;
use App\States\Decisions\Exceptions\NoReplacementLine;

/**
 * A state's decision on one hook: a deny, a rewrite, or a delegate that hands the hook to the state below. The allow
 * is what its caller answers when no state decided.
 */
final readonly class Decision implements ReplyPart
{
    private function __construct(public Reply $reply) {}

    /**
     * What the walk answers when every state passed: only the caller answers it, never a state.
     */
    public static function allow(): self
    {
        return new self(SimpleReply::Allow);
    }

    /**
     * Not this state's to decide: the state below is asked. A state that decides in one path answers this in the
     * others, never null.
     */
    public static function delegate(): self
    {
        return new self(SimpleReply::Delegate);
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
        if (! $this->reply instanceof Rewritten) {
            throw NoReplacementLine::forReply($this->replyType()->value);
        }

        return $this->reply->line;
    }

    /**
     * The reason a denial or a held stop gives the agent.
     */
    public function refusalReason(): AgentText
    {
        if (! $this->reply instanceof Refused) {
            throw NoRefusalReason::forReply($this->replyType()->value);
        }

        return $this->reply->reason()->text;
    }

    public function replyType(): ReplyType
    {
        return $this->reply->type();
    }
}

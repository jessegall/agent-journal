<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Contracts\Reply;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;
use App\Deprecated\States\Decisions\Enums\SimpleReply;
use App\Deprecated\States\Decisions\Exceptions\NoRefusalReason;
use App\Deprecated\States\Decisions\Exceptions\NoReplacementLine;
use App\Deprecated\States\Decisions\Refused;
use App\Deprecated\States\Decisions\DecisionReason;
use App\Deprecated\States\Decisions\Rewritten;

/**
 * A state's decision on one hook: a deny, a rewrite, or a delegate that hands the hook to the state below. The allow
 * is what its caller answers when no state decided.
 *
 * @deprecated
 */
final readonly class StateReplyDecision implements ReplyPiece
{
    private function __construct(public Reply $reply) {}

    /**
     * An explicit permission, or the default answer when the walk ends without a decision.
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
        return new self(new Refused(new DecisionReason(AgentText::ofKeyOrText($reason))));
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
        if (! $this->isRewritten()) {
            throw NoReplacementLine::forReply($this->replyType()->value);
        }

        return $this->reply->line;
    }

    /**
     * The reason a denial or a held stop gives the agent.
     */
    public function refusalReason(): AgentText
    {
        if (! $this->isRefused()) {
            throw NoRefusalReason::forReply($this->replyType()->value);
        }

        return $this->reply->reason()->text;
    }

    public function replyType(): ReplyType
    {
        return $this->reply->type();
    }

    /** @phpstan-assert-if-true Rewritten $this->reply */
    private function isRewritten(): bool
    {
        return $this->reply instanceof Rewritten;
    }

    /** @phpstan-assert-if-true Refused $this->reply */
    private function isRefused(): bool
    {
        return $this->reply instanceof Refused;
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\ContextBudget;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Dtos\ContextReceipt;
use App\Deprecated\Support\Storage\Data\WalkStep;
use PhpOption\Option;
use App\Deprecated\States\AgentStack;

/**
 * What one walk ends with: the answering decision, the context every visited state added, the messages among it, the
 * commands and events the states answered with, in order, and the steps taken, with the stack as the walk left it.
 *
 * @deprecated
 */
final readonly class HookReply
{
    /**
     * The decision the walk itself gave, kept when a decider replaces it, such as a rewrite a driver cannot take.
     */
    public StateReplyDecision $walkedDecision;

    /**
     * @param  list<string>  $context
     * @param  list<WalkStep>  $steps
     * @param  list<string>  $messages
     * @param  list<Command<mixed>|Event>  $effects
     * @param  list<ContextReceipt>  $receipts  the context lines whose states hear back once the reply holds them
     * @param  list<string>  $optionalContext  the context lines that may be left out when the context has no room
     */
    public function __construct(
        public StateReplyDecision $decision,
        public array $context,
        public array $steps,
        public AgentStack $stack,
        public array $messages = [],
        public array $effects = [],
        public array $receipts = [],
        public array $optionalContext = [],
    ) {
        $this->walkedDecision = $decision;
    }

    /**
     * The same walk replied to by another decision on another stack, such as a refused rewrite on the stack from before
     * it.
     */
    public function replacedBy(StateReplyDecision $decision, AgentStack $stack): self
    {
        return $this->decidedAs($decision, $stack);
    }

    /**
     * The decision shown for the tool call. Admitted calls display the line the agent or a state supplied.
     */
    public function shownDecision(): StateReplyDecision
    {
        if ($this->isRefused()) {
            return $this->decision;
        }

        return $this->walkedDecision;
    }

    /**
     * The answer with its optional context lines added while they fit the budget, and one line counting those that did
     * not fit.
     */
    public function withOptionalContextWithin(ContextBudget $budget, AgentTextRenderer $texts): self
    {
        $given = $this->contextWithin($budget, $texts);

        return clone ($this, ['context' => [...$this->context, ...$given], 'optionalContext' => []]);
    }

    /**
     * The same answer with reminders read before the walk put first in its context.
     *
     * @param  list<string>  $reminders
     * @param  list<ContextReceipt>  $receipts  the reminders' receipts, so each is consumed only once a reply held it
     */
    public function withRemindersFirst(array $reminders, array $receipts = []): self
    {
        return clone ($this, [
            'context' => [...$reminders, ...$this->context],
            'receipts' => [...$receipts, ...$this->receipts],
        ]);
    }

    /**
     * The receipt keys whose every line the reply the driver received holds.
     *
     * @return list<string>
     */
    public function receiptKeysHeldBy(string $reply): array
    {
        $retained = $this->retainedReceipts($reply);
        $keys = array_keys($retained);

        return array_map(strval(...), $keys);
    }

    /**
     * The same answer with one more line at the end of its context.
     */
    public function withContextAdded(string $line): self
    {
        return clone ($this, ['context' => [...$this->context, $line]]);
    }

    /**
     * The lines shown beside the decision: each once, and none that repeats the refusal reason shown with them.
     *
     * @return list<string>
     */
    public function shownContext(AgentTextRenderer $texts): array
    {
        $reason = $this->reason($texts);

        $unique = array_unique($this->context);
        $context = array_diff($unique, $reason);

        return array_values($context);
    }

    /**
     * The instruction the stack this walk left shows.
     *
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return $this->stack->instruction();
    }

    public function isRewrite(): bool
    {
        return $this->decision->replyType() === ReplyType::Rewrite;
    }

    public function isRefused(): bool
    {
        return $this->decision->replyType() === ReplyType::Deny;
    }

    public function isAllowed(): bool
    {
        return $this->decision->replyType() === ReplyType::Allow;
    }

    /**
     * This rewrite, accepted after its replacement was walked: the replacement's stack and the context and steps of
     * both walks.
     */
    public function acceptedWith(self $replacement): self
    {
        return $this->withFollowingWalk($replacement)->decidedAs($this->decision, $replacement->stack);
    }

    /**
     * The refusal of a replacement, with the stack as it was before the rewrite was proposed.
     */
    public function refusedOn(AgentStack $stackBefore, self $rewrite): self
    {
        return $rewrite->withFollowingWalk($this)->decidedAs($this->decision, $stackBefore);
    }

    private function decidedAs(StateReplyDecision $decision, AgentStack $stack): self
    {
        return clone ($this, ['decision' => $decision, 'stack' => $stack]);
    }

    private function withFollowingWalk(self $following): self
    {
        return clone ($this, [
            'context' => [...$this->context, ...$following->context],
            'steps' => [...$this->steps, ...$following->steps],
            'messages' => [...$this->messages, ...$following->messages],
            'effects' => [...$this->effects, ...$following->effects],
        ]);
    }

    /**
     * @return array{}|array{string}
     */
    private function reason(AgentTextRenderer $texts): array
    {
        if (! $this->isRefused()) {
            return [];
        }

        return [$texts->render($this->decision->refusalReason())];
    }

    /** @return array<int|string, true> */
    private function retainedReceipts(string $reply): array
    {
        $held = [];
        $missed = [];

        foreach ($this->receipts as $receipt) {
            if ($receipt->isHeldBy($reply)) {
                $held[$receipt->receiptKey] = true;
            } else {
                $missed[$receipt->receiptKey] = true;
            }
        }

        return array_diff_key($held, $missed);
    }

    /** @return list<string> */
    private function contextWithin(ContextBudget $budget, AgentTextRenderer $texts): array
    {
        $given = [];
        $left = $budget->characters;
        $omitted = 0;

        foreach ($this->optionalContext as $line) {
            if ($this->exceedsRemainingContext($line, $left)) {
                $omitted++;

                continue;
            }

            $given[] = $line;
            $left -= mb_strlen($line);
        }

        if ($this->hasOmittedContext($omitted)) {
            $given[] = $texts->render(AgentText::of('core.reminders.more', ['count' => $omitted]));
        }

        return $given;
    }

    private function exceedsRemainingContext(string $line, int $left): bool
    {
        return mb_strlen($line) > $left;
    }

    private function hasOmittedContext(int $omitted): bool
    {
        return $omitted > 0;
    }
}

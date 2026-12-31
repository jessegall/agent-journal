<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\WalkEffect;
use App\Engine\States\Data\SharedRefusalData;
use Override;

/**
 * What a state yields to decide a hook: it lets the driver go on, or stops it with a reason.
 */
final readonly class StateResponse implements WalkEffect
{
    /**
     * @param  HookDecision  $decision
     * @param  Option<string>  $reason
     * @param  Option<string>  $topic  what the refusal is about, such as memory, when only one of that topic is shown
     * @param  bool  $isAtStop  whether it keeps an agent working that wanted to stop
     * @param  Option<SharedRefusalData>  $shared  for a refusal told as one with those that share it
     */
    private function __construct(
        public HookDecision $decision,
        public Option $reason = new None(),
        public Option $topic = new None(),
        public bool $isAtStop = false,
        public Option $shared = new None(),
    ) {}

    /**
     * An answer that allows.
     */
    public static function allow(): self
    {
        return new self(HookDecision::Allow);
    }

    /**
     * An answer that denies, with the reason.
     */
    public static function deny(string $reason): self
    {
        $refusedWith = Some::create($reason);

        return new self(HookDecision::Deny, $refusedWith);
    }

    /**
     * An answer that denies with a refusal told as one with those that share it.
     */
    public static function denyTogether(SharedRefusalData $shared): self
    {
        $refusedWith = Some::create($shared->told());

        return new self(HookDecision::Deny, $refusedWith, shared: Some::create($shared));
    }

    /**
     * An answer that keeps the agent working instead of stopping, with what to do first. Its words until now are
     * kept for the user, so it is instructed not to write about the journal.
     *
     * @param  string  $reason
     * @param  Option<string>  $topic  what it is about, when only the first refusal of that topic is shown
     * @return self
     */
    public static function refuseStop(string $reason, Option $topic = new None()): self
    {
        $refusedWith = Some::create($reason);

        return new self(HookDecision::Deny, $refusedWith, $topic, isAtStop: true);
    }

    /**
     * An answer that ends the driver's turn, with the reason.
     */
    public static function stop(string $reason): self
    {
        $stoppedWith = Some::create($reason);

        return new self(HookDecision::Stop, $stoppedWith);
    }

    /**
     * Whether the other decides the same with the same words.
     */
    public function isSameAs(self $other): bool
    {
        return $this->decision->is($other->decision) && $this->reason->isSameAs($other->reason);
    }

    /**
     * Whether the agent needs no more than the other: it says the same, or it is about the same topic.
     */
    public function isCoveredBy(self $other): bool
    {
        return $this->isOfSameTopic($other) || $this->isSameAs($other);
    }

    /**
     * Whether both answers are about the same topic.
     */
    private function isOfSameTopic(self $other): bool
    {
        return $this->topic->isDefined() && $this->topic->isSameAs($other->topic);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->addResponse($this);
    }
}

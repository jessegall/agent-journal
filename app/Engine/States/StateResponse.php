<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * What a state yields to decide a hook: it lets the driver go on, or stops it with a reason.
 */
final readonly class StateResponse implements WalkEffect
{
    /**
     * @param  HookDecision  $decision
     * @param  Option<string>  $reason
     */
    private function __construct(public HookDecision $decision, public Option $reason = new None()) {}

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
     * An answer that keeps the agent working instead of stopping, with what to do first. Its words until now are
     * kept for the user, so it is instructed not to write about the journal.
     */
    public static function refuseStop(string $reason): self
    {
        return self::deny("{$reason} ".__('core.prompts.words_are_kept'));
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
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->decideFrame($this);
    }
}

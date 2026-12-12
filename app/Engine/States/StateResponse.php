<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a state yields to decide a hook: it lets the program go on, or stops it with a reason.
 */
final readonly class StateResponse
{
    /**
     * What an agent reads after the reason its stop is refused.
     */
    public const string WORDS_ARE_KEPT = 'The user gets what you just wrote, so do not repeat it. Do not write about this request; add only what is new for the user.';

    /**
     * @param  Option<string>  $reason
     */
    private function __construct(public HookDecision $decision, public Option $reason) {}

    /**
     * An answer that allows.
     */
    public static function allow(): self
    {
        return new self(HookDecision::Allow, None::create());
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
     * kept for the user, so it is asked not to write about the journal.
     */
    public static function refuseStop(string $reason): self
    {
        return self::deny("{$reason} ".self::WORDS_ARE_KEPT);
    }

    /**
     * An answer that ends the program's turn, with the reason.
     */
    public static function stop(string $reason): self
    {
        $stoppedWith = Some::create($reason);

        return new self(HookDecision::Stop, $stoppedWith);
    }
}

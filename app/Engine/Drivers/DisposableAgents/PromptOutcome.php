<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\PromptFailure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a driver printed for one prompt: its answer or why there is none, and the tokens it measured, also for an answer
 * nobody can use.
 */
final class PromptOutcome extends JournalDto
{
    /**
     * @param  Option<array<array-key, mixed>>  $values  what it answered; none when that is not complete
     * @param  Option<int>  $usedTokens  none when it did not measure them, which is not the same as zero
     * @param  Option<PromptFailure>  $failure
     */
    public function __construct(
        public readonly Option $values,
        public readonly Option $usedTokens,
        public readonly Option $failure,
    ) {}

    /**
     * The outcome of a driver that came to a good end with these values.
     *
     * @param  Option<array<array-key, mixed>>  $values
     * @param  Option<int>  $usedTokens
     * @return self
     */
    public static function answered(Option $values, Option $usedTokens): self
    {
        if ($values->isDefined()) {
            return new self($values, $usedTokens, new None());
        }

        return self::failed(PromptFailure::NoAnswer, $usedTokens);
    }

    /**
     * The outcome of a driver whose answer cannot be used.
     *
     * @param  PromptFailure  $failure
     * @param  Option<int>  $usedTokens
     * @return self
     */
    public static function failed(PromptFailure $failure, Option $usedTokens = new None()): self
    {
        return new self(new None(), $usedTokens, new Some($failure));
    }

    /**
     * The same tokens without the answer.
     */
    public function withoutAnswer(PromptFailure $failure): self
    {
        return self::failed($failure, $this->usedTokens);
    }
}

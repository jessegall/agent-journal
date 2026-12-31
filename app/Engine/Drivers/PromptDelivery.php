<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;

/**
 * Says when a prompt is handed to a driver: begin just before the write that may hand it over, and taken once after
 * the whole prompt was written. A write that fails never counts as taken, and nothing is written twice.
 */
final readonly class PromptDelivery
{
    /**
     * @param  Closure(): void  $begin  runs just before the prompt may be handed over
     * @param  Closure(): void  $taken  runs once the driver has the whole prompt
     * @param  Closure(): void  $refused  runs when the driver refused the prompt
     * @param  Option<ProviderPatience>  $patience  how long the answer is waited for; none when nobody follows that
     */
    public function __construct(
        private Closure $begin,
        private Closure $taken,
        private Closure $refused,
        public Option $patience = new None(),
    ) {}

    /**
     * A delivery nobody follows, for a caller that only sends.
     */
    public static function unfollowed(): self
    {
        return new self(self::nothing(...), self::nothing(...), self::nothing(...));
    }

    /**
     * A delivery of which only the moment the prompt is handed over is followed.
     *
     * @param  Closure(): void  $begin
     * @return self
     */
    public static function begunBy(Closure $begin): self
    {
        return new self($begin, self::nothing(...), self::nothing(...));
    }

    /**
     * The same delivery, which also calls this once the driver has the whole prompt.
     *
     * @param  Closure(): void  $taken
     * @return self
     */
    public function alsoTakenBy(Closure $taken): self
    {
        return clone ($this, ['taken' => $this->notifyTaken($taken, ...)]);
    }

    /**
     * The same delivery, whose answer is waited for with this patience.
     */
    public function within(ProviderPatience $patience): self
    {
        return clone ($this, ['patience' => new Some($patience)]);
    }

    /**
     * Calls what was added, and then what was there before it.
     *
     * @param  Closure(): void  $added
     */
    private function notifyTaken(Closure $added): void
    {
        $added();

        ($this->taken)();
    }

    /**
     * Runs the write that hands the prompt over, and reports what became of it; nothing is reported for a prompt of which
     * the driver never reported whether it has it.
     *
     * @param  Closure(): PromptOutcome  $write
     * @return PromptOutcome
     */
    public function transfer(Closure $write): PromptOutcome
    {
        ($this->begin)();

        $outcome = $write();

        match ($outcome) {
            PromptOutcome::Taken => ($this->taken)(),
            PromptOutcome::Refused => ($this->refused)(),
            PromptOutcome::Unknown => null,
        };

        return $outcome;
    }

    /**
     * Does nothing, for a moment nobody follows.
     */
    private static function nothing(): void {}
}

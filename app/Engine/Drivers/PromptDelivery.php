<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use Closure;

/**
 * Says when a prompt is handed to a program: begin just before the write that may hand it over, and taken once after
 * the whole prompt was written. A write that fails never counts as taken, and nothing is written twice.
 */
final readonly class PromptDelivery
{
    /**
     * @param  Closure(): void  $begin  runs just before the prompt may be handed over
     * @param  Closure(): void  $taken  runs once the whole prompt was handed over
     */
    public function __construct(private Closure $begin, private Closure $taken) {}

    /**
     * A delivery nobody follows, for a caller that only sends.
     */
    public static function unfollowed(): self
    {
        return new self(self::nothing(...), self::nothing(...));
    }

    /**
     * Runs the write that hands the prompt over, between begin and taken.
     *
     * @param  Closure(): void  $write
     * @return void
     */
    public function transfer(Closure $write): void
    {
        ($this->begin)();

        $write();

        ($this->taken)();
    }

    /**
     * Does nothing, for a moment nobody follows.
     */
    private static function nothing(): void {}
}

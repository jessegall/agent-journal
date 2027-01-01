<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Closure;
use PDOException;
use Throwable;

/**
 * Asks one goal source, so that one that fails leaves the others standing.
 */
final readonly class GoalSourceCall
{
    /**
     * What the source gives, or the fallback when it throws, which is reported. A failure of the database goes through.
     *
     * @template TAnswer
     *
     * @param  Closure(): TAnswer  $ask
     * @param  TAnswer  $fallback
     * @return TAnswer
     */
    public static function answerOr(Closure $ask, mixed $fallback): mixed
    {
        try {
            return $ask();
        } catch (PDOException $lost) {
            // The transaction is lost with it, so the whole work has to fail.
            throw $lost;
        } catch (Throwable $failure) {
            report($failure);

            return $fallback;
        }
    }
}

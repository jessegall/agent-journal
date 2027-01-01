<?php

declare(strict_types=1);

namespace App\Engine\Goals;

use App\Engine\Goals\Contracts\ConditionalGoal;
use PDOException;
use Throwable;

/**
 * Says whether the goal of a record still counts.
 */
final readonly class GoalCondition
{
    /**
     * Yes for a record without a condition of its own. One whose condition fails is reported and counts for nothing until
     * it is asked again; a failure of the database goes through.
     */
    public static function isMet(object $record): bool
    {
        if (! $record instanceof ConditionalGoal) {
            return true;
        }

        try {
            return $record->isNeeded();
        } catch (PDOException $lost) {
            // The transaction is lost with it, so the whole work has to fail.
            throw $lost;
        } catch (Throwable $failure) {
            report($failure);

            return false;
        }
    }
}

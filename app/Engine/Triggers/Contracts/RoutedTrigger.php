<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\Data\TriggerConditionData;

/**
 * A trigger that happens in a record, told apart by the facts of its event.
 */
interface RoutedTrigger extends Trigger
{
    /**
     * Whether what happened meets the condition.
     */
    public function matchesRoute(EventRouteData $route, TriggerConditionData $condition): bool;

    /**
     * Whether the subject still belongs to the place.
     */
    public function reaches(RecordReference $place, RecordReference $subject): bool;
}

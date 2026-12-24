<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\OccurrenceData;

/**
 * A condition supplied by the domain that owns an event.
 */
interface Trigger
{
    /**
     * The words a user chooses the trigger by.
     */
    public function label(): string;

    /**
     * The icon of an automation that waits for it.
     */
    public function icon(): Icon;

    /**
     * Whether the occurrence meets the saved condition.
     */
    public function matches(OccurrenceData $occurrence, EventTriggerData $condition): bool;

    /**
     * Whether this subject still belongs to the place.
     */
    public function reaches(RecordReference $place, RecordReference $subject): bool;
}

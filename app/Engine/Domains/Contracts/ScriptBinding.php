<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;

/**
 * A kind of record a script can belong to: which of them an actor has, and who may change their scripts.
 */
interface ScriptBinding
{
    /**
     * The type of the records, as a record reference writes it.
     */
    public function recordType(): string;

    /**
     * The records of this type the actor has, whose scripts run for it.
     *
     * @param  Actor  $actor
     * @return list<RecordReference>
     */
    public function recordsOf(Actor $actor): array;

    /**
     * Whether the actor may change the scripts of the record.
     */
    public function canEdit(Actor $actor, RecordReference $record): bool;
}

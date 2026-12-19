<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;

/**
 * A kind of record a script can belong to, and which of them an actor has.
 */
interface ScriptBinding
{
    /**
     * The class of the records.
     *
     * @return class-string<RootModel>
     */
    public function record(): string;

    /**
     * The records of this kind the actor has, whose scripts run for it.
     *
     * @param  Actor  $actor
     * @return list<RecordReference>
     */
    public function recordsOf(Actor $actor): array;
}

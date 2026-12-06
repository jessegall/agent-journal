<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Agents\Enums\AccessType;

/**
 * A policy that decides on one record. Each concrete class has a public
 * permits(Actor $actor, <its model> $record, AccessType $access): Illuminate\Auth\Access\Response, typed to its own
 * model, which Laravel's Gate calls once the grant is held; registration checks it at boot.
 */
interface RecordPolicy extends Policy
{
    /**
     * Whether the policy decides this access only with the record in hand, never on its model class alone.
     */
    public static function requiresRecord(AccessType $access): bool;
}

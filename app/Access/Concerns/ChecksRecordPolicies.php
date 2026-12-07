<?php

declare(strict_types=1);

namespace App\Access\Concerns;

use App\Access\Contracts\RecordPolicy;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Support\Reflection\Reflector;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * For an authorizer that has allowed an access: a record policy then decides on the locked record through the Gate.
 */
trait ChecksRecordPolicies
{
    /**
     * The record policy's response on the record, or allowed when the policy decides without one.
     *
     * @param  class-string  $policy
     */
    private static function recordResponse(Gate $gate, string $policy, Actor $actor, object|string $subject, AccessType $access): Response
    {
        if (! Reflector::extendsType($policy, RecordPolicy::class) || ! $policy::requiresRecord($access)) {
            return Response::allow();
        }

        if (! is_object($subject)) {
            return Response::deny('This access requires a record.');
        }

        return $gate->forUser($actor)->inspect('permits', [$subject, $access]);
    }
}

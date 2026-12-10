<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\Actors\ActorReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated
 */
interface SessionOriginProvider
{
    /**
     * Drops what was noted about the session the record came from.
     */
    public function forget(Model $record): void;

    /**
     * Whether the record came from the session the current request runs in.
     */
    public function isFromCurrentSession(Model $record): bool;

    /**
     * Whether the record came from an ended session of the actor's direct subagent.
     */
    public function isFromEndedChildSession(Model $record, ActorReference $actor): bool;

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $records
     */
    public function limitToCurrentSession(Builder $records): void;

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $records
     * @return Builder<T>
     */
    public function fromSession(Builder $records, string $sessionId): Builder;
}

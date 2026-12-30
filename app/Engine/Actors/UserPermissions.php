<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Reflection\Reflector;
use App\Engine\Search\Contracts\PrivateRecord;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Every user may see and do everything, whoever made it; later permissions of users start here.
 */
#[Scoped]
final readonly class UserPermissions
{
    public function __construct(private UserReader $users, private Gate $gate) {}

    /**
     * Whether the actor is a user, who finds and changes every record.
     */
    public function coversAll(Actor $actor): bool
    {
        return in_array($actor->actorId(), $this->users->ids(), true);
    }

    /**
     * Whether the actor is a user who reads every record of the class: any user, unless its policy decides for users too.
     *
     * @param  Actor  $actor
     * @param  class-string<RootModel>  $class
     * @return bool
     */
    public function readsEvery(Actor $actor, string $class): bool
    {
        return $this->coversAll($actor) && ! $this->decidesForUsers($class);
    }

    /**
     * Limits a query of private records to those the viewer may see; a user sees them all.
     *
     * @template T of RootModel&PrivateRecord
     *
     * @param  ModelQuery<T>  $query
     * @param  class-string<T>  $class
     * @param  Actor  $viewer
     * @return void
     */
    public function limitToViewer(ModelQuery $query, string $class, Actor $viewer): void
    {
        if (! $this->coversAll($viewer)) {
            $class::limitToViewer($query, $viewer);
        }
    }

    /**
     * Whether the actor may, without asking the policy of the subject: a user, unless that policy decides for users too.
     *
     * @param  Actor  $actor
     * @param  mixed  $subject  the record or model class the policy decides about
     * @return bool
     */
    public function skipsPolicyOf(Actor $actor, mixed $subject): bool
    {
        return $this->coversAll($actor)
            && is_object($this->gate->getPolicyFor($subject))
            && ! $this->decidesForUsers($subject);
    }

    /**
     * Whether the policy of the subject is asked about users too.
     *
     * @param  mixed  $subject  the record or model class the policy decides about
     * @return bool
     */
    private function decidesForUsers(mixed $subject): bool
    {
        $policy = $this->gate->getPolicyFor($subject);

        return is_object($policy) && Reflector::of($policy::class)->findAttribute(DecidesForUsers::class)->isDefined();
    }
}

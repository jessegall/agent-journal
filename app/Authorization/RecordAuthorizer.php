<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use WeakMap;

/**
 * Says what the policies allow an actor on a record. A page needs the same for each of its actions, so every decision is
 * made once in a request.
 */
#[Scoped]
final class RecordAuthorizer
{
    /**
     * The decisions made for each request, by the actor, what it wants and the record.
     *
     * @var WeakMap<Request, array<string, bool>>
     */
    private WeakMap $made;

    public function __construct(private readonly Gate $gate, private readonly Container $container)
    {
        $this->made = new WeakMap();
    }

    /**
     * Whether the policy allows the actor the record with the id; a record that is gone refuses nobody.
     */
    public function allows(Actor $actor, Policy $policy, string $recordId): bool
    {
        $request = $this->container->make(Request::class);
        $key = "{$actor->actorId()} {$policy->ability->value} {$policy->model} {$recordId}";

        $this->made[$request] ??= [];

        return $this->made[$request][$key] ??= $this->decide($actor, $policy, $recordId);
    }

    /**
     * What the policy of the record decides.
     */
    private function decide(Actor $actor, Policy $policy, string $recordId): bool
    {
        if ($this->isOpenToUsers($policy) && $this->isSignedIn($actor)) {
            return true;
        }

        return $policy->recordWith($recordId)
            ->map(fn (Model $record): bool => $this->gate->forUser($actor)->allows($policy->ability, $record))
            ->getOrElse(true);
    }

    /**
     * Whether every user may do everything with the records of the policy, so none has to be read.
     */
    private function isOpenToUsers(Policy $policy): bool
    {
        return $this->gate->getPolicyFor($policy->model) instanceof OwnedRecordPolicy;
    }

    /**
     * Whether the actor is the user who made the request.
     */
    private function isSignedIn(Actor $actor): bool
    {
        $user = $this->container->make(Request::class)->user();

        return $user instanceof User && $user->actorId() === $actor->actorId();
    }
}

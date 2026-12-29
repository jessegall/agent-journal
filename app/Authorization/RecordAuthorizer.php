<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Options\Option;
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

    /**
     * The records read for each request, by their model and id, as the actions of one page are about the same record.
     *
     * @var WeakMap<Request, array<string, Option<Model>>>
     */
    private WeakMap $records;

    public function __construct(
        private readonly Gate $gate,
        private readonly Container $container,
        private readonly UserPermissions $permissions,
    ) {
        $this->made = new WeakMap();
        $this->records = new WeakMap();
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
        if ($this->permissions->skipsPolicyOf($actor, $policy->model)) {
            return true;
        }

        return $this->recordOf($policy, $recordId)
            ->map(fn (Model $record): bool => $this->gate->forUser($actor)->allows($policy->ability, $record))
            ->getOrElse(true);
    }

    /**
     * The record the policy decides about, read once in a request; none when it is gone.
     *
     * @param  Policy  $policy
     * @param  string  $recordId
     * @return Option<Model>
     */
    private function recordOf(Policy $policy, string $recordId): Option
    {
        $request = $this->container->make(Request::class);
        $key = "{$policy->model} {$recordId}";

        $this->records[$request] ??= [];

        return $this->records[$request][$key] ??= $policy->recordWith($recordId);
    }
}

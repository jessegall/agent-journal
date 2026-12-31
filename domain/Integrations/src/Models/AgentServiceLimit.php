<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Events\AgentServicesLimited;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Resources\AgentServiceLimitResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * What narrows the services of one agent: the list it was given, and its parent, whose list holds for it too.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $parent_actor_id
 * @property bool $is_limited
 * @property array<string, string> $accesses
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> limited()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_service_limits')]
final class AgentServiceLimit extends RootModel
{
    /**
     * @column accesses array<string, string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'parent_actor_id' => ClearableOption::class,
            'is_limited' => 'boolean',
            'accesses' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The row of the agent, a new one that narrows nothing when it has none. A parent given is kept, unless one is already.
     *
     * @param  string  $actorId
     * @param  Option<string>  $parent  the actor of its parent
     * @return self
     */
    public static function create(string $actorId, Option $parent = new None()): self
    {
        $row = self::query()->forActors([$actorId])->option()->getOrCall(static function () use ($actorId): self {
            $new = new self();

            $new->actor_id = $actorId;
            $new->is_limited = false;
            $new->accesses = [];

            return $new;
        });

        if ($parent->isDefined() && $row->parent_actor_id->isEmpty()) {
            $row->parent_actor_id = $parent;

            $row->save();
        }

        return $row;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the agent this list in the place of the one it had; none takes its list away.
     *
     * @param  Option<array<string, ChatAccountAccess>>  $accesses  by the id of the account
     *
     * @throws IntegrationAccountRefused for an account that is not there, and an access its service does not take
     */
    public function limitTo(Option $accesses = new None()): void
    {
        $this->is_limited = $accesses->isDefined();

        $this->accesses = array_map(
            static fn (ChatAccountAccess $access): string => $access->value,
            self::fittingOf($accesses->getOrElse([])),
        );

        $this->save();

        $this->raise(new AgentServicesLimited($this->actor_id));
    }

    // ----------[ Getters ]----------

    /**
     * The list, by the id of the account; none without one.
     *
     * @return Option<array<string, ChatAccountAccess>>
     */
    public function list(): Option
    {
        return Option::when($this->is_limited, fn (): array => array_map(ChatAccountAccess::from(...), $this->accesses));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentServiceLimitResource
    {
        return AgentServiceLimitResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Those of the list whose account is there, refused for an access its service does not take.
     *
     * @param  array<string, ChatAccountAccess>  $accesses
     * @return array<string, ChatAccountAccess>
     */
    private static function fittingOf(array $accesses): array
    {
        $accounts = IntegrationAccount::query()->whereKey(array_keys($accesses))->get()->keyBy('id');
        $fitting = [];

        foreach ($accounts as $accountId => $account) {
            if (! in_array($accesses[$accountId], $account->chatAccesses(), true)) {
                throw IntegrationAccountRefused::limitAccess($account->displayName(), $account->chatAccesses());
            }

            $fitting[$accountId] = $accesses[$accountId];
        }

        return $fitting;
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the rows of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Keeps the rows that hold a list.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function limited(Builder $query): void
    {
        $query->where('is_limited', true);
    }
}

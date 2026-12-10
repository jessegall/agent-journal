<?php

declare(strict_types=1);

namespace Domain\Agents\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Domains\RootModel;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Data\UpdateAgentData;
use Domain\Agents\Events\AgentCreated;
use Domain\Agents\Events\AgentDeleted;
use Domain\Agents\Events\AgentUpdated;
use Domain\Agents\Exceptions\AgentRefused;
use Domain\Agents\Resources\AgentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The named, numbered profile of one actor: the root of the Agents domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $driver
 * @property string $model
 * @property Option<string> $account_id
 */
#[Table('agents')]
final class Agent extends RootModel
{
    private const int NAME_MAX_LENGTH = 120;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['account_id' => OptionCast::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent for an actor that has none yet, with the next agent number.
     */
    public static function create(Actor $actor, CreateAgentData $data): self
    {
        $name = trim($data->name);
        self::assertValidName($name);
        self::assertActorFree($actor);

        $agent = new self();
        $agent->actor_id = $actor->getKey();
        $agent->number = self::nextNumber();
        $agent->name = $name;
        $agent->driver = $data->driver;
        $agent->model = $data->model;
        $agent->account_id = Option::fromValue($data->accountId)->filterNot(self::isLeftOut(...));
        $agent->save();
        $agent->raise(new AgentCreated($agent->id, $agent->actor_id, $agent->number, $agent->name));

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the agent's name and raises the update.
     */
    public function updateWith(UpdateAgentData $data): void
    {
        $name = trim($data->name);
        self::assertValidName($name);

        if ($name === $this->name) {
            return;
        }

        $this->name = $name;
        $this->save();
        $this->raise(new AgentUpdated($this->id, $this->actor_id, $this->number, $this->name));
    }

    /**
     * Removes the agent; its actor stays.
     */
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new AgentDeleted($this->id, $this->actor_id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * The actor this agent is the profile of.
     */
    public function actor(): Actor
    {
        return new KeyedActor($this->actor_id);
    }

    public function asResource(): AgentResource
    {
        return AgentResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $name): void
    {
        if ($name === '' || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw AgentRefused::invalidName($name);
        }
    }

    /**
     * Refuses an actor that is an agent already.
     */
    private static function assertActorFree(Actor $actor): void
    {
        if (self::query()->withActor($actor)->exists()) {
            throw AgentRefused::actorAlreadyUsed($actor->getKey());
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether a value of the data was left out, as an agent made without an account leaves its account.
     */
    private static function isLeftOut(mixed $value): bool
    {
        return $value instanceof Optional;
    }

    /**
     * The next value of the agents' own sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('agents_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the agent of the actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->getKey());
    }

    /**
     * Keeps the agents of the actors.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Orders the agents by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the agents whose name holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('name', '%'.$words.'%');
    }
}

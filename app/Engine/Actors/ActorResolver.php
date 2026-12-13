<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordTypeRegistry;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Reads an actor by its id: an actor record, such as an agent's, or a user who signs in.
 */
final readonly class ActorResolver
{
    /**
     * The record type every actor is stored as.
     */
    private const string ACTOR_TYPE = 'actor';

    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The actor of the id; refused when no actor has it.
     */
    public function actorOf(string $id): Actor
    {
        $class = $this->records->classOf(self::ACTOR_TYPE);
        $record = $class::findById($id)->getOrCall(static fn (): User => User::query()->findOrFail($id));

        if (! $record instanceof Actor) {
            throw new ModelNotFoundException()->setModel($class, [$id]);
        }

        return $record;
    }

    /**
     * The actors of the ids that exist, actor records and users together, in one read of each.
     *
     * @param  list<string>  $ids
     * @return list<Actor>
     */
    public function actorsOf(array $ids): array
    {
        $class = $this->records->classOf(self::ACTOR_TYPE);
        $records = $class::query()->findMany($ids);
        $users = User::query()->findMany($ids);
        $actors = [];

        foreach ($records->concat($users) as $record) {
            if ($record instanceof Actor) {
                $actors[] = $record;
            }
        }

        return $actors;
    }
}

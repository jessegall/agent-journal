<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordTypeRegistry;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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

        return $this->findActor($id)->getOrThrow(new ModelNotFoundException()->setModel($class, [$id]));
    }

    /**
     * The actor of the id; none when no actor has it.
     *
     * @param  string  $id
     * @return Option<Actor>
     */
    public function findActor(string $id): Option
    {
        $class = $this->records->classOf(self::ACTOR_TYPE);
        $record = $class::findById($id)->getOrCall(static fn (): User|null => User::query()->find($id));

        return Option::fromValue($record)->flatMap(self::asActor(...));
    }

    /**
     * The record as an actor; none for a record that is no actor.
     *
     * @param  object  $record
     * @return Option<Actor>
     */
    private static function asActor(object $record): Option
    {
        if ($record instanceof Actor) {
            return new Some($record);
        }

        return None::create();
    }
}

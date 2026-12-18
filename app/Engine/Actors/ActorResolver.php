<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Records\RecordTypeRegistry;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Reads an actor by its id: an actor record, such as an agent's, or a user who signs in.
 */
final readonly class ActorResolver
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The actor of the id; refused when no actor has it.
     */
    public function actorOf(string $id): Actor
    {
        $class = $this->actorRecordClass();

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
        $class = $this->actorRecordClass();
        $record = $class::findById($id)->getOrCall(static fn (): User|null => User::query()->find($id));

        return Option::fromValue($record)->flatMap(self::asActor(...));
    }

    /**
     * The classes whose records are actors: the actor record a domain offers, and the user who signs in.
     *
     * @return list<class-string<Actor>>
     */
    public function actorClasses(): array
    {
        $recordClass = $this->records->findClassFilling(Actor::class);

        /**
         * @var list<class-string<Actor>> $classes
         */
        $classes = [
            ...$recordClass->map(static fn (string $class): array => [$class])->getOrElse([]),
            User::class,
        ];

        return $classes;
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

    /**
     * The class of the actor records a domain offers; refused when none does.
     *
     * @return class-string<RootModel>
     */
    private function actorRecordClass(): string
    {
        return $this->records->findClassFilling(Actor::class)->getOrThrow(RecordTypeUnknown::for(Actor::class));
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorSource;
use App\Engine\Actors\Contracts\ActorSourceProvider;
use App\Engine\Domains\DomainObjectResolver;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordTypeRegistry;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Reads an actor by its id: an actor record, such as an agent's, or a user who signs in.
 */
final readonly class ActorResolver
{
    public function __construct(private DomainObjectResolver $objects, private RecordTypeRegistry $records) {}

    /**
     * The actor of the id; refused when no actor has it.
     */
    public function actorOf(string $id): Actor
    {
        $missing = new ModelNotFoundException()->setModel(User::class, [$id]);

        return $this->findActor($id)->getOrThrow($missing);
    }

    /**
     * The actor of the id; none when no actor has it.
     *
     * @param  string  $id
     * @return Option<Actor>
     */
    public function findActor(string $id): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->find($id) as $actor) {
                return new Some($actor);
            }
        }

        $user = User::query()->find($id);

        return Option::fromValue($user);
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
     * Every source of actors the enabled domains offer.
     *
     * @return list<ActorSource>
     */
    private function sources(): array
    {
        return $this->objects->objectsOf(ActorSourceProvider::class, self::sourcesOf(...));
    }

    /**
     * The sources of actors the domain offers.
     *
     * @param  ActorSourceProvider  $domain
     * @return list<class-string<ActorSource>>
     */
    private static function sourcesOf(ActorSourceProvider $domain): array
    {
        return $domain->actorSources();
    }
}

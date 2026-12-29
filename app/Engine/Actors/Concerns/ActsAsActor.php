<?php

declare(strict_types=1);

namespace App\Engine\Actors\Concerns;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Models\Actor;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Makes a record with a name an actor: its actor is created with it, carries its name and answers for it.
 */
trait ActsAsActor
{
    /**
     * Follows the saves of the record once its own steps, such as a default name, are in place.
     */
    protected static function bootActsAsActor(): void
    {
        self::whenBooted(self::followSaves(...));
    }

    /**
     * The actor the record is.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Actor::class, static::actorColumn());
    }

    /**
     * {@inheritDoc}
     */
    public function actorId(): string
    {
        return $this->getAttribute(static::actorColumn());
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return $this->actor->name();
    }

    /**
     * The column that holds the id of the actor.
     */
    protected static function actorColumn(): string
    {
        return 'actor_id';
    }

    /**
     * Creates the actor before the record is saved the first time, and renames it with the record.
     */
    private static function followSaves(): void
    {
        self::creating(self::createActor(...));

        self::updated(self::renameActor(...));
    }

    /**
     * Creates an actor under the name of the new record and links it.
     */
    private static function createActor(self $record): void
    {
        $actor = new Actor();

        $actor->name = $record->name;

        $actor->save();

        app(ActorResolver::class)->keep($actor);

        $record->actor()->associate($actor);
    }

    /**
     * Gives the actor the name of the record when that changed.
     */
    private static function renameActor(self $record): void
    {
        if ($record->wasChanged('name')) {
            $record->actor->name = $record->name;

            $record->actor->save();

            app(ActorResolver::class)->forget($record->actor->id);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Records\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Events\LinkCreated;
use App\Engine\Records\Events\LinkDeleted;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Records\RecordReference;
use App\Engine\Records\Resources\LinkResource;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Two records of any domains joined, in either direction: the engine's own root.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $source_type
 * @property string $source_id
 * @property string $target_type
 * @property string $target_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> between(\App\Engine\Records\RecordReference $one, \App\Engine\Records\RecordReference $different)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('record_links')]
final class Link extends RootModel
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * A new link between two records not linked yet, either way round.
     */
    public static function create(Actor $actor, RecordReference $source, RecordReference $target): self
    {
        self::assertNotItself($source, $target);
        self::assertNotLinked($source, $target);

        $link = new self();

        $link->actor_id = $actor->getKey();
        $link->source_type = $source->type;
        $link->source_id = $source->id;
        $link->target_type = $target->type;
        $link->target_id = $target->id;

        $link->save();

        $link->raise(new LinkCreated($link->id, $source->toText(), $target->toText()));

        return $link;
    }

    // ----------[ Mutations ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new LinkDeleted($this->id, $this->source()->toText(), $this->target()->toText()));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LinkResource
    {
        return LinkResource::from([
            'id' => $this->id,
            'source' => $this->source()->toText(),
            'target' => $this->target()->toText(),
        ]);
    }

    /**
     * The record the link starts from.
     */
    public function source(): RecordReference
    {
        return new RecordReference($this->source_type, $this->source_id);
    }

    /**
     * The record the link points to.
     */
    public function target(): RecordReference
    {
        return new RecordReference($this->target_type, $this->target_id);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a link from a record to itself.
     */
    private static function assertNotItself(RecordReference $source, RecordReference $target): void
    {
        if ($source->is($target)) {
            throw LinkRefused::toItself($source->toText());
        }
    }

    /**
     * Refuses a link between two records that are linked already.
     */
    private static function assertNotLinked(RecordReference $source, RecordReference $target): void
    {
        if (self::query()->between($source, $target)->exists()) {
            throw LinkRefused::alreadyLinked($source->toText(), $target->toText());
        }
    }

    // ----------[ Internals ]----------

    /**
     * The condition that the record stands at this end of the link, its type and its id alike.
     *
     * @param  string  $end
     * @param  RecordReference  $record
     * @return Closure(Builder<self>): Builder<self>
     */
    private static function endIs(string $end, RecordReference $record): Closure
    {
        return static fn (Builder $query): Builder => $query
            ->where("{$end}_type", $record->type)
            ->where("{$end}_id", $record->id);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the links to those that have the record at either end.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function ofRecord(Builder $query, RecordReference $record): void
    {
        $query->where(self::endIs('source', $record))->orWhere(self::endIs('target', $record));
    }

    /**
     * Limits the links to those that join the two records, whichever end each is on.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $one
     * @param  RecordReference  $different
     */
    #[Scope]
    protected function between(Builder $query, RecordReference $one, RecordReference $different): void
    {
        $query->ofRecord($one)->ofRecord($different);
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Records\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Concerns\NamesRecords;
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
 * @method static \App\Engine\Domains\ModelQuery<static> amongIds(list<string> $ids, list<string> $otherIds)
 * @method static \App\Engine\Domains\ModelQuery<static> between(\App\Engine\Records\RecordReference $one, \App\Engine\Records\RecordReference $different)
 * @method static \App\Engine\Domains\ModelQuery<static> endingAt(\App\Engine\Records\RecordReference $record, string $type)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> joiningAny(string $type, list<string> $ids, string $linkedType)
 * @method static \App\Engine\Domains\ModelQuery<static> joiningType(\App\Engine\Records\RecordReference $record, string $type)
 * @method static \App\Engine\Domains\ModelQuery<static> namingGone(string $end, string $type, \Illuminate\Database\Eloquent\Model $named)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startingAt(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> startingAtAny(string $type, list<string> $ids)
 *
 * @mixin \Eloquent
 */
#[Table('record_links')]
final class Link extends RootModel
{
    use BelongsToOneActor;
    use NamesRecords;

    // ----------[ Constructors ]----------

    /**
     * A new link between two records not linked yet, either way round.
     */
    public static function create(Actor $actor, RecordReference $source, RecordReference $target): self
    {
        self::assertNotItself($source, $target);
        self::assertNotLinked($source, $target);

        $link = new self();

        $link->setActor($actor);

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
    public static function recordEnds(): array
    {
        return ['source', 'target'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LinkResource
    {
        return LinkResource::from($this);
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

    /**
     * The record at the end of the link where the given record does not stand.
     */
    public function endBeside(RecordReference $record): RecordReference
    {
        if ($this->source()->equals($record)) {
            return $this->target();
        }

        return $this->source();
    }

    /**
     * The record at the end of the link that is none of the records of the type.
     *
     * @param  string  $type
     * @param  list<string>  $ids
     * @return RecordReference
     */
    public function endOutside(string $type, array $ids): RecordReference
    {
        if ($this->source_type === $type && in_array($this->source_id, $ids, true)) {
            return $this->target();
        }

        return $this->source();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a link from a record to itself.
     */
    private static function assertNotItself(RecordReference $source, RecordReference $target): void
    {
        if ($source->equals($target)) {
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
    protected function forRecord(Builder $query, RecordReference $record): void
    {
        $query->where(self::endIs('source', $record))->orWhere(self::endIs('target', $record));
    }

    /**
     * Limits the links to those that go from the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function startingAt(Builder $query, RecordReference $record): void
    {
        $query->where(self::endIs('source', $record));
    }

    /**
     * Limits the links to those that go from one of the records of the type.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function startingAtAny(Builder $query, string $type, array $ids): void
    {
        $query->where('source_type', $type)->whereIn('source_id', $ids);
    }

    /**
     * Limits the links to those that go from a record of the type to the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     * @param  string  $type
     */
    #[Scope]
    protected function endingAt(Builder $query, RecordReference $record, string $type): void
    {
        $query->where(self::endIs('target', $record))->where('source_type', $type);
    }

    /**
     * Limits the links to those that join the record and one of the type, whichever end each is on.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     * @param  string  $type
     */
    #[Scope]
    protected function joiningType(Builder $query, RecordReference $record, string $type): void
    {
        $query
            ->where(
                static fn (Builder $links) => $links->where(
                    self::endIs('source', $record),
                )->where('target_type', $type),
            )
            ->orWhere(
                static fn (Builder $links) => $links->where(
                    self::endIs('target', $record),
                )->where('source_type', $type),
            );
    }

    /**
     * Limits the links to those that join one of the records of the type and one of the linked type, whichever end each is
     * on.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  list<string>  $ids
     * @param  string  $linkedType
     */
    #[Scope]
    protected function joiningAny(Builder $query, string $type, array $ids, string $linkedType): void
    {
        $query
            ->where(static fn (Builder $links) => $links->startingAtAny($type, $ids)->where('target_type', $linkedType))
            ->orWhere(
                static fn (Builder $links) => $links
                    ->where('target_type', $type)
                    ->whereIn('target_id', $ids)
                    ->where('source_type', $linkedType),
            );
    }

    /**
     * Limits the links to those that join one of the records and one of the others, by their ids, whichever end each is
     * on.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     * @param  list<string>  $otherIds
     */
    #[Scope]
    protected function amongIds(Builder $query, array $ids, array $otherIds): void
    {
        $query
            ->where(static fn (Builder $links) => $links->whereIn('source_id', $ids)->whereIn('target_id', $otherIds))
            ->orWhere(static fn (Builder $links) => $links->whereIn('target_id', $ids)->whereIn('source_id', $otherIds));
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
        $query->forRecord($one)->forRecord($different);
    }
}

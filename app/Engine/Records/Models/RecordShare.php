<?php

declare(strict_types=1);

namespace App\Engine\Records\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Concerns\NamesRecords;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Enums\AudienceType;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\Events\RecordShareEnded;
use App\Engine\Records\RecordReference;
use App\Engine\Records\Resources\RecordShareResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A record of an agent that others find as well: one agent, or everybody who works in a project.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $record_type
 * @property string $record_id
 * @property AudienceType $audience_type
 * @property string $audience_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecords(string $type, list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> havingAudience(\App\Engine\Records\Dto\Audience $audience)
 * @method static \App\Engine\Domains\ModelQuery<static> namingGone(string $end, string $type, \Illuminate\Database\Eloquent\Model $named)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> ofTypeWithAny(string $type, non-empty-list<\App\Engine\Records\Dto\Audience> $audiences)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> recordIdsWithAny(string $type, non-empty-list<\App\Engine\Records\Dto\Audience> $audiences)
 *
 * @mixin \Eloquent
 */
#[Table('record_shares')]
final class RecordShare extends RootModel
{
    use BelongsToOneActor;
    use NamesRecords;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['audience_type' => AudienceType::class];
    }

    // ----------[ Constructors ]----------

    /**
     * Shares the record; one that is shared with them already stays as it is.
     */
    public static function between(Actor $actor, RecordReference $record, Audience $audience): self
    {
        foreach (self::query()->ofRecord($record)->havingAudience($audience)->option() as $known) {
            return $known;
        }

        $share = new self();

        $share->setActor($actor);

        $share->record_type = $record->type;
        $share->record_id = $record->id;
        $share->audience_type = $audience->type;
        $share->audience_id = $audience->id;

        $share->save();

        $share->raise(new RecordShared($share->id, $record->toText(), $actor->actorId(), $audience));

        return $share;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the share of the record with them; nothing happens to one that is not shared with them.
     */
    public static function endBetween(RecordReference $record, Audience $audience): void
    {
        foreach (self::query()->ofRecord($record)->havingAudience($audience)->get() as $share) {
            $share->delete();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new RecordShareEnded($this->record()->toText(), [$this->audience()->toText()]));

        return $deleted;
    }

    /**
     * Ends the shares of one record together.
     *
     * @param  list<self>  $shares
     */
    public static function endTogether(array $shares): void
    {
        foreach (array_slice($shares, 0, 1) as $first) {
            $record = $first->record();
            $ids = array_map(static fn (self $share): string => $share->id, $shares);
            $audiences = array_map(static fn (self $share): string => $share->audience()->toText(), $shares);

            self::query()->ofRecord($record)->whereKey($ids)->delete();

            $first->raise(new RecordShareEnded($record->toText(), $audiences));
        }
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function recordEnds(): array
    {
        return ['record'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RecordShareResource
    {
        return RecordShareResource::from($this);
    }

    /**
     * The record that is shared.
     */
    public function record(): RecordReference
    {
        return new RecordReference($this->record_type, $this->record_id);
    }

    /**
     * With whom the record is shared.
     */
    public function audience(): Audience
    {
        return $this->audience_type->audienceOf($this->audience_id);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the shares to those of the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function ofRecord(Builder $query, RecordReference $record): void
    {
        $query->where('record_type', $record->type)->where('record_id', $record->id);
    }

    /**
     * Limits the shares to those of the records of the type, the first shared first.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function forRecords(Builder $query, string $type, array $ids): void
    {
        $query->where('record_type', $type)->whereIn('record_id', $ids)->orderBy('id');
    }

    /**
     * Limits the shares to those with the audience.
     *
     * @param  Builder<self>  $query
     * @param  Audience  $audience
     */
    #[Scope]
    protected function havingAudience(Builder $query, Audience $audience): void
    {
        $query->where('audience_type', $audience->type)->where('audience_id', $audience->id);
    }

    /**
     * Limits the shares to those of records of the type with one of the audiences.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  non-empty-list<Audience>  $audiences
     */
    #[Scope]
    protected function ofTypeWithAny(Builder $query, string $type, array $audiences): void
    {
        $query->where('record_type', $type)->where(self::amongAudiences(?, $audiences));
    }

    /**
     * Selects the ids of the records of the type that are shared with one of the audiences.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  non-empty-list<Audience>  $audiences
     */
    #[Scope]
    protected function recordIdsWithAny(Builder $query, string $type, array $audiences): void
    {
        $query->ofTypeWithAny($type, $audiences)->select('record_id');
    }

    /**
     * Narrows the shares to those of one of the audiences.
     *
     * @param  Builder<self>  $any
     * @param  non-empty-list<Audience>  $audiences
     */
    private static function amongAudiences(Builder $any, array $audiences): void
    {
        foreach ($audiences as $audience) {
            $any->orWhere(self::ofAudience(?, $audience));
        }
    }

    /**
     * Narrows the shares to those of the audience.
     *
     * @param  Builder<self>  $one
     * @param  Audience  $audience
     */
    private static function ofAudience(Builder $one, Audience $audience): void
    {
        $one->where('audience_type', $audience->type)->where('audience_id', $audience->id);
    }
}

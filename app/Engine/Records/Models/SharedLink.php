<?php

declare(strict_types=1);

namespace App\Engine\Records\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\RecordReference;
use App\Engine\Records\Resources\SharedLinkResource;
use App\Engine\Sharing\Dto\SharedLinkIssue;
use App\Engine\Sharing\Dto\SharedLinkUpdate;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Enums\ShareLifetime;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;

/**
 * The one public link of a shared record, which stays when it ends.
 *
 * @property string $id
 * @property string $record_type
 * @property string $record_id
 * @property string $issuer_actor_id
 * @property int $generation
 * @property ClearableOption<string> $copy_id
 * @property ClearableOption<string> $key_digest
 * @property ClearableOption<string> $key_reference
 * @property ClearableOption<string> $password_digest
 * @property bool $never_ends
 * @property Carbon|null $expires_at
 * @property string $operation_id
 * @property string $operation_digest
 * @property array<array-key, mixed> $receipt
 * @property Carbon $issued_at
 * @property Carbon|null $ended_at
 * @property ClearableOption<string> $end_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> awayFrom(string $origin)
 * @method static \App\Engine\Domains\ModelQuery<static> endedWithSecret()
 * @method static \App\Engine\Domains\ModelQuery<static> expired()
 * @method static \App\Engine\Domains\ModelQuery<static> forRecords(string $type, list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> forTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> issuedBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> showingUnsafe(int $oldestSafe)
 * @method static \App\Engine\Domains\ModelQuery<static> throughDoor(\App\Engine\Sharing\Enums\LinkDoor $door)
 *
 * @mixin \Eloquent
 */
#[Table('shared_links')]
final class SharedLink extends RootModel
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'copy_id' => ClearableOption::class,
            'key_digest' => ClearableOption::class,
            'key_reference' => ClearableOption::class,
            'password_digest' => ClearableOption::class,
            'never_ends' => 'boolean',
            'expires_at' => 'datetime',
            'receipt' => 'array',
            'issued_at' => 'datetime',
            'ended_at' => 'datetime',
            'end_reason' => ClearableOption::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the link of the record in one write, only while it is at the generation; false when it is at another one or
     * is not open.
     */
    public static function end(RecordReference $record, int $generation, SharedLinkEndReason $reason): bool
    {
        return self::query()->forRecords($record->type, [$record->id])->open()->where('generation', $generation)
            ->update(self::endedValues($reason)) === 1;
    }

    /**
     * Ends each link of the query that still opens.
     *
     * @param  ModelQuery<self>  $links
     * @param  SharedLinkEndReason  $reason
     * @return void
     */
    public static function endAll(ModelQuery $links, SharedLinkEndReason $reason): void
    {
        $links->open()->update(self::endedValues($reason));
    }

    /**
     * Ends the link of a record that is going, with the pages of it still under review.
     */
    public static function closeRecord(RecordReference $record): void
    {
        self::endAll(self::query()->forRecords($record->type, [$record->id]), SharedLinkEndReason::RecordGone);

        SharedCopy::dropReviewsOf(SharedCopy::query()->forRecords($record->type, [$record->id]));
    }

    /**
     * Gives the record its link, in place of the one of the generation the person saw; false when it is at another one.
     *
     * @param  RecordReference  $record
     * @param  Actor  $issuer
     * @param  SharedLinkIssue  $issue
     * @param  string  $reference  where the key is sealed
     * @param  array<string, mixed>  $receipt  what a press that lost its answer is told again
     * @return bool
     */
    public static function write(
        RecordReference $record,
        Actor $issuer,
        SharedLinkIssue $issue,
        string $reference,
        array $receipt,
    ): bool {
        $isForGood = $issue->lifetime->is(ShareLifetime::Never);

        $values = [
            'issuer_actor_id' => $issuer->actorId(),
            'generation' => $issue->generation + 1,
            'copy_id' => $issue->copyId,
            'key_digest' => $issue->keyDigest,
            'key_reference' => $reference,
            'password_digest' => $issue->passwordDigest->getOrElse(null),
            'never_ends' => $isForGood,
            'expires_at' => $isForGood ? null : DB::raw("now() + interval '{$issue->lifetime->value} days'"),
            'operation_id' => $issue->operationId,
            'operation_digest' => $issue->inputs($issuer->actorId()),
            'receipt' => json_encode($receipt, JSON_THROW_ON_ERROR),
            'issued_at' => DB::raw('now()'),
            'ended_at' => null,
            'end_reason' => null,
        ];

        if ($issue->generation === 0) {
            return self::query()->insertOrIgnore([
                ...$values,
                'id' => Str::lower((string) Str::ulid()),
                'record_type' => $record->type,
                'record_id' => $record->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]) === 1;
        }

        return self::query()->forRecords($record->type, [$record->id])->where('generation', $issue->generation)
            ->update($values) === 1;
    }

    /**
     * Shows another page under the same link, key and end, only while it is open at the generation; false when not.
     *
     * @param  RecordReference  $record
     * @param  Actor  $presser
     * @param  SharedLinkUpdate  $update
     * @param  string  $reference  where the key is sealed for the next generation
     * @param  array<string, mixed>  $receipt
     * @return bool
     */
    public static function swap(
        RecordReference $record,
        Actor $presser,
        SharedLinkUpdate $update,
        string $reference,
        array $receipt,
    ): bool {
        return self::query()->forRecords($record->type, [$record->id])->open()->where('generation', $update->generation)
            ->whereRaw('(never_ends OR expires_at > now())')
            ->update([
                'generation' => $update->generation + 1,
                'copy_id' => $update->copyId,
                'key_reference' => $reference,
                'operation_id' => $update->operationId,
                'operation_digest' => $update->inputs($presser->actorId()),
                'receipt' => json_encode($receipt, JSON_THROW_ON_ERROR),
            ]) === 1;
    }

    /**
     * Who the sealed key of the link of that generation is opened for.
     */
    public static function keyOwner(RecordReference $record, int $generation): string
    {
        return "shared-link:{$record->type}:{$record->id}:{$generation}";
    }

    /**
     * Lets go of where the key was sealed, once that is erased; a key sealed since stays.
     */
    public static function forgetSecret(string $linkId, string $reference): void
    {
        self::query()->whereKey($linkId)->where('key_reference', $reference)->update(['key_reference' => null]);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SharedLinkResource
    {
        return SharedLinkResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the links to those that still hold their key, expired ones among them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotNull('key_digest');
    }

    /**
     * Limits the links to those whose time is over, by the time of the database.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->whereRaw('expires_at <= now()');
    }

    /**
     * Limits the links to those of the records of one type.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function forRecords(Builder $query, string $type, array $ids): void
    {
        $query->where('record_type', $type)->whereIn('record_id', $ids);
    }

    /**
     * Limits the links to those of records of these types.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $types
     */
    #[Scope]
    protected function forTypes(Builder $query, array $types): void
    {
        $query->whereIn('record_type', $types);
    }

    /**
     * Limits the links to those the actor issued.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function issuedBy(Builder $query, string $actorId): void
    {
        $query->where('issuer_actor_id', $actorId);
    }

    /**
     * Limits the links to those shown through the door.
     *
     * @param  Builder<self>  $query
     * @param  LinkDoor  $door
     */
    #[Scope]
    protected function throughDoor(Builder $query, LinkDoor $door): void
    {
        $query->whereIn('copy_id', SharedCopy::query()->where('door', $door->value)->select('id'));
    }

    /**
     * Limits the links to those shown at another address than this one.
     *
     * @param  Builder<self>  $query
     * @param  string  $origin
     */
    #[Scope]
    protected function awayFrom(Builder $query, string $origin): void
    {
        $query->whereIn('copy_id', SharedCopy::query()->where('origin', '!=', $origin)->select('id'));
    }

    /**
     * Limits the links to those that show a copy made before the oldest one that is safe.
     *
     * @param  Builder<self>  $query
     * @param  int  $oldestSafe
     */
    #[Scope]
    protected function showingUnsafe(Builder $query, int $oldestSafe): void
    {
        $query->whereIn('copy_id', SharedCopy::query()->where('safety_number', '<', $oldestSafe)->select('id'));
    }

    /**
     * Limits the links to those that were ended and whose key is still sealed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedWithSecret(Builder $query): void
    {
        $query->whereNotNull('key_reference')->whereNotNull('ended_at');
    }

    // ----------[ Internals ]----------

    /**
     * The values an ended link has, one generation on. Where its key is sealed stays until that is erased.
     *
     * @param  SharedLinkEndReason  $reason
     * @return array<string, mixed>
     */
    private static function endedValues(SharedLinkEndReason $reason): array
    {
        return [
            'copy_id' => null,
            'key_digest' => null,
            'password_digest' => null,
            'generation' => DB::raw('generation + 1'),
            'ended_at' => DB::raw('now()'),
            'end_reason' => $reason->value,
        ];
    }
}

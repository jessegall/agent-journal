<?php

declare(strict_types=1);

namespace App\Engine\Records\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\RecordReference;
use App\Engine\Records\Resources\SharedCopyResource;
use App\Engine\Sharing\Dto\ReviewedPage;
use App\Engine\Sharing\ReaderRules;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The frozen file of one shared record, as a person reviews it or as its link shows it.
 *
 * @property string $id
 * @property string $record_type
 * @property string $record_id
 * @property string $owner_actor_id
 * @property string $source_fingerprint
 * @property string $origin
 * @property string $door
 * @property string $writer_rules
 * @property int $safety_number
 * @property string $manifest_hash
 * @property int $bytes
 * @property string $digest
 * @property Carbon|null $approved_at
 * @property Carbon|null $remove_after
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $title
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forRecords(string $type, list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('shared_copies')]
final class SharedCopy extends RootModel
{
    /**
     * The disk that holds the page of each copy, <copy>/1.
     */
    public const string DISK = 'shared-copies';

    /**
     * The most reviews one round lets go of.
     */
    private const int ROUND_LIMIT = 100;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'safety_number' => 'integer',
            'bytes' => 'integer',
            'title' => ClearableOption::class,
            'approved_at' => 'datetime',
            'remove_after' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A page a person is reviewing, which is removed after a day unless it is approved; refused when the record no
     * longer has the texts it was made of.
     *
     * @param  Actor  $owner
     * @param  ReviewedPage  $page
     * @param  string  $writer
     * @param  Option<string>  $current  the fingerprint of the texts the record has now
     * @return self
     */
    public static function create(Actor $owner, ReviewedPage $page, string $writer, Option $current = new None()): self
    {
        self::assertUnchanged($page, $current);

        $copy = new self();

        $copy->id = $page->id;
        $copy->source_fingerprint = $page->fingerprint;
        $copy->writer_rules = $writer;
        $copy->safety_number = ReaderRules::OLDEST_SAFE_COPY;
        $copy->manifest_hash = $page->manifest;
        $copy->digest = $page->digest;
        $copy->bytes = $page->bytes;
        $copy->title = new Some($page->title);
        $copy->record_type = $page->record->type;
        $copy->record_id = $page->record->id;
        $copy->owner_actor_id = $owner->actorId();
        $copy->origin = $page->address->origin;
        $copy->door = $page->address->door->value;
        $copy->remove_after = now()->addDay();

        $copy->save();

        return $copy;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the page for good, as a link shows it from now on.
     */
    public function approve(): void
    {
        $this->approved_at = now();
        $this->remove_after = null;

        $this->save();
    }

    /**
     * Deletes the reviews of the record the actor has open, and gives their ids.
     *
     * @param  RecordReference  $record
     * @param  Actor  $owner
     * @return list<string>
     */
    public static function dropReviews(RecordReference $record, Actor $owner): array
    {
        $open = self::query()->where('record_type', $record->type)->where('record_id', $record->id)
            ->where('owner_actor_id', $owner->actorId())->whereNull('approved_at');

        $ids = $open->limit(self::ROUND_LIMIT)->textsOf('id');

        self::query()->whereKey($ids)->delete();

        return $ids;
    }

    /**
     * Deletes the reviews that were never approved and whose time is over.
     */
    public static function dropAbandoned(): void
    {
        $ids = self::query()->whereNull('approved_at')->where('remove_after', '<', now())
            ->limit(self::ROUND_LIMIT)->textsOf('id');

        self::query()->whereKey($ids)->delete();
    }

    /**
     * Deletes the reviews of the query; a copy a link was given is left alone.
     *
     * @param  ModelQuery<self>  $copies
     */
    public static function dropReviewsOf(ModelQuery $copies): void
    {
        $copies->whereNull('approved_at')->delete();
    }

    /**
     * Deletes the approved copies no link shows anymore.
     */
    public static function dropUnshown(): void
    {
        $shown = SharedLink::query()->whereNotNull('copy_id')->select('copy_id');

        $ids = self::query()->whereNotNull('approved_at')->whereNotIn('id', $shown)->limit(self::ROUND_LIMIT)
            ->textsOf('id');

        self::query()->whereKey($ids)->delete();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a page made of texts the record no longer has.
     *
     * @param  ReviewedPage  $page
     * @param  Option<string>  $current
     * @return void
     */
    private static function assertUnchanged(ReviewedPage $page, Option $current = new None()): void
    {
        if ($current->filter(static fn (string $fingerprint): bool => $fingerprint === $page->fingerprint)->isEmpty()) {
            throw SharedPageRefused::changed();
        }
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SharedCopyResource
    {
        return SharedCopyResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the copies to those of the records of one type.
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
}

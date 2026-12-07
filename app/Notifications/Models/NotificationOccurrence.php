<?php

declare(strict_types=1);

namespace App\Notifications\Models;

use App\Mcp\Concerns\Linkable;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use App\Notifications\Models\Concerns\Api\NotificationOccurrenceRelationApi;
use App\Notifications\Resources\NotificationOccurrenceResource;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $occurrence_key
 * @property NotificationSourceType $source_type
 * @property string $target_key
 * @property string $target_id
 * @property CarbonImmutable|null $created_at
 *
 * @mixin \Eloquent
 */
#[Table('notification_occurrences')]
final class NotificationOccurrence extends JournalModel implements RootModel
{
    use InsertsAbsentRecords;
    use Linkable;
    use NotificationOccurrenceRelationApi;

    public const ?string UPDATED_AT = null;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'source_type' => NotificationSourceType::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The occurrence of this key, inserted unless the key is already taken; isNew() distinguishes a replay.
     */
    public static function create(string $key, NotificationSourceType $source, NotificationTarget $target): self
    {
        $occurrence = new self();
        $occurrence->occurrence_key = $key;
        $occurrence->source_type = $source;
        $occurrence->target_key = $target->key;
        $occurrence->target_id = $target->id;

        $occurrence->id = $occurrence->newUniqueId();
        $occurrence->insertIfAbsent();

        return $occurrence;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this call inserted the occurrence, rather than meeting one of the same key.
     */
    public function isNew(): bool
    {
        return $this->wasRecentlyCreated;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): NotificationOccurrenceResource
    {
        return NotificationOccurrenceResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function keyed(Builder $query, string $key): void
    {
        $query->where('occurrence_key', $key);
    }

    /**
     * Occurrences of one target type whose target id the query lists.
     *
     * @param  Builder<self>  $query
     * @param  Builder<*>  $ids
     */
    #[Scope]
    protected function targeting(Builder $query, string $key, Builder $ids): void
    {
        $query->where('target_key', $key)->whereIn('target_id', $ids);
    }

    /**
     * The occurrences about the target.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function subjectTarget(Builder $query, string $targetKey, string $targetId): void
    {
        $query->where('target_key', $targetKey)->where('target_id', $targetId);
    }

    /**
     * The notification receipts of the record.
     *
     * @return HasMany<NotificationReceipt, $this>
     */
    public function notificationReceipts(): HasMany
    {
        return $this->hasMany(NotificationReceipt::class, 'occurrence_id');
    }
}

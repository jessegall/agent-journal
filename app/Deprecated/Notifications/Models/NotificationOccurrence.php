<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use App\Deprecated\Notifications\Enums\NotificationSourceType;
use App\Deprecated\Notifications\Models\Concerns\Api\NotificationOccurrenceRelationApi;
use App\Deprecated\Notifications\Resources\NotificationOccurrenceResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Deprecated\Notifications\Models\NotificationReceipt;

/**
 * @property string $id
 * @property string $occurrence_key
 * @property NotificationSourceType $source_type
 * @property string $target_key
 * @property string $target_id
 * @property CarbonImmutable|null $created_at
 * @property-read Collection<int, NotificationReceipt> $notificationReceipts
 * @property-read int|null $notification_receipts_count
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('notification_occurrences')]
final class NotificationOccurrence extends JournalModel implements RootModel
{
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
     * The occurrence of this key. The caller has asked that the key was not delivered before.
     */
    public static function create(string $key, NotificationSourceType $source, NotificationTarget $target): self
    {
        $occurrence = new self();
        $occurrence->occurrence_key = $key;
        $occurrence->source_type = $source;
        $occurrence->target_key = $target->key;
        $occurrence->target_id = $target->id;

        $occurrence->id = $occurrence->newUniqueId();
        $occurrence->saveAndAssert();

        return $occurrence;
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
    #[Scope, ResolverNarrowing]
    protected function keyed(Builder $query, string $key): void
    {
        $query->where('occurrence_key', $key);
    }

    /**
     * Occurrences of one target type whose target id is one of these.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function targeting(Builder $query, string $key, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->where('target_key', $key)->whereIn('target_id', $flatIds);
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

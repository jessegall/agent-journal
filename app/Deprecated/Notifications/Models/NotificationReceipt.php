<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Notifications\Events\NotificationReceiptHidden;
use App\Deprecated\Notifications\Events\NotificationReceiptRead;
use App\Deprecated\Notifications\Resources\NotificationReceiptResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Notifications\Models\NotificationOccurrence;
use App\Deprecated\Notifications\Models\NotificationScope;

/**
 * @property string $id
 * @property string $occurrence_id
 * @property string $scope_id
 * @property int $sequence
 * @property CarbonImmutable|null $read_at
 * @property CarbonImmutable|null $hidden_at
 * @property CarbonImmutable|null $created_at
 * @property-read NotificationOccurrence $occurrence
 * @property-read RecordMetadata $record_metadata
 * @property-read NotificationScope $scope
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('notification_receipts')]
final class NotificationReceipt extends JournalModel
{
    use Linkable;

    public const ?string UPDATED_AT = null;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'read_at' => 'immutable_datetime',
            'hidden_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The scope's receipt of the occurrence at the scope's next sequence.
     */
    public static function create(NotificationOccurrence $occurrence, NotificationScope $scope): self
    {
        $receipt = new self();
        $receipt->occurrence_id = $occurrence->id;
        $receipt->scope_id = $scope->id;
        $receipt->sequence = $scope->next_sequence;

        $receipt->id = $receipt->newUniqueId();
        $receipt->saveAndAssert();

        return $receipt;
    }

    // ----------[ Mutations ]----------

    /**
     * Marks the receipt read once; a second call changes nothing and keeps the first read time.
     */
    public function markRead(CarbonImmutable $at): bool
    {
        if ($this->read_at !== null) {
            return false;
        }

        $this->read_at = $at;
        $this->saveAndAssert();
        $this->raise(new NotificationReceiptRead($this->id));

        return true;
    }

    /**
     * Hides the receipt from its recipient's list and count; hiding it again changes nothing.
     */
    public function hide(CarbonImmutable $at): bool
    {
        if ($this->hidden_at !== null) {
            return false;
        }

        $this->hidden_at = $at;
        $this->saveAndAssert();
        $this->raise(new NotificationReceiptHidden($this->id));

        return true;
    }

    // ----------[ Predicates ]----------

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * Whether the receipt counts toward its scope's unread count: unread and not hidden.
     */
    public function isCounted(): bool
    {
        return $this->read_at === null && $this->hidden_at === null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): NotificationReceiptResource
    {
        return NotificationReceiptResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<NotificationOccurrence, $this>
     */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(NotificationOccurrence::class, 'occurrence_id');
    }

    // ----------[ Scopes ]----------

    /**
     * The records with their occurrence loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function loadingOccurrence(Builder $query): void
    {
        $query->with('occurrence');
    }

    /**
     * The receipts of occurrences whose subject is the target.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSubject(Builder $query, string $targetKey, string $targetId): void
    {
        $query->whereHas('occurrence', static fn (Builder $occurrence) => $occurrence->subjectTarget($targetKey, $targetId));
    }

    /**
     * The receipts of occurrences that target any of the ids.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function ofOccurrencesTargeting(Builder $query, string $targetKey, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereHas('occurrence', static fn (Builder $occurrence) => $occurrence->targeting($targetKey, $flatIds));
    }

    /**
     * The scope's receipts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inScope(Builder $query, string $scopeId): void
    {
        $query->where('scope_id', $scopeId);
    }

    /**
     * The receipts not hidden.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull('hidden_at');
    }

    /**
     * The receipts not read yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * The receipts before that sequence number; all of them with none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function beforeSequence(Builder $query, int|null $sequence = null): void
    {
        $query->when($sequence !== null, fn (Builder $older) => $older->where('sequence', '<', $sequence));
    }

    /**
     * The receipts after the first sequence number, up to and with the second.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inSequenceRange(Builder $query, int $after, int $through): void
    {
        $query->where('sequence', '>', $after)->where('sequence', '<=', $through);
    }

    /**
     * The receipts newest sequence number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestSequenceFirst(Builder $query): void
    {
        $query->orderByDesc('sequence');
    }

    /**
     * The receipts in the order of their sequence number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inSequenceOrder(Builder $query): void
    {
        $query->orderBy('sequence');
    }

    /**
     * The receipts of the occurrences the query selects.
     *
     * @param  Builder<self>  $query
     * @param  Builder<NotificationOccurrence>  $occurrences
     */
    #[Scope]
    protected function ofOccurrences(Builder $query, Builder $occurrences): void
    {
        $query->whereIn('occurrence_id', $occurrences->select('id'));
    }

    /**
     * The scope the record belongs to.
     *
     * @return BelongsTo<NotificationScope, $this>
     */
    public function scope(): BelongsTo
    {
        return $this->belongsTo(NotificationScope::class, 'scope_id');
    }
}

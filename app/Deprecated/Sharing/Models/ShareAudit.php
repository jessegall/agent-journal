<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Enums\ShareAuditActor;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Resources\ShareAuditResource;
use App\Deprecated\Sharing\Support\ShareAuditEntry;
use App\Deprecated\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Sharing\Models\Share;

/**
 * @property string $id
 * @property string|null $share_id
 * @property ShareAuditType $type
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $reason_code
 * @property CarbonImmutable $created_at
 * @property-read ShareAuditEntry $entry
 * @property-read RecordMetadata $record_metadata
 * @property-read Share|null $share
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShareAudit extends JournalModel
{
    use Linkable;
    use OrdersById;

    public const null UPDATED_AT = null;

    /**
     * How long a public read's row is kept.
     */
    private const int READ_DAYS = 30;

    /**
     * How long a step of a share's life is kept after the share ended.
     */
    private const int LIFECYCLE_DAYS = 365;

    /**
     * The most audit rows one pruning run removes.
     */
    public const int PRUNE_BATCH = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ShareAuditType::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Appends a fact about one share, or, with no share, about the installation's sharing as a whole, such as a
     * gateway change.
     */
    public static function create(Share $share, ShareAuditType $type, ActorReference $actor, string|null $reasonCode = null): self
    {
        $audit = new self();
        $audit->share_id = $share->id;
        $audit->record($type, $actor, $reasonCode);

        return $audit;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareAuditResource
    {
        return ShareAuditResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The row as the share's owner reads it: a public read shows an unknown visitor, any other step its actor's role:
     * the owner, the requesting agent or the system.
     *
     * @return Attribute<ShareAuditEntry, never>
     */
    protected function entry(): Attribute
    {
        return Accessor::get(fn () => new ShareAuditEntry(
            $this->id,
            $this->type,
            $this->created_at,
            $this->reason_code,
            $this->shownActor(),
        ));
    }

    // ----------[ Internals ]----------

    private function shownActor(): ShareAuditActor
    {
        if ($this->type->isRead()) {
            return ShareAuditActor::Visitor;
        }

        return ShareAuditActor::forStoredType($this->actor_type);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThan(Builder $query, string $id): void
    {
        $query->where('id', '<', $id);
    }

    /**
     * The rows older than that row; all of them with none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThanWhenNamed(Builder $query, string|null $after = null): void
    {
        $query->when($after, fn (Builder $older, string $id) => $older->olderThan($id));
    }

    /**
     * The share rows past their retention then: a public read after its days, a step of a share's life once the
     * share ended long enough ago.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastRetentionAt(Builder $query, CarbonImmutable $now): void
    {
        $reads = array_map(fn (ShareAuditType $type) => $type->value, ShareAuditType::readTypes());
        $endedLongAgo = Share::query()->endedBefore($now->subDays(self::LIFECYCLE_DAYS));
        $readCutoff = $now->subDays(self::READ_DAYS);

        $query
            ->whereNotNull('share_id')
            ->where(fn (Builder $expired) => $expired->expiredRecords($reads, $readCutoff, $endedLongAgo));
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<'activated'|'activation_failed'|'approved'|'created'|'expired'|'read_allowed'|'read_denied'|'retried'|'revoked'|'scope_refreshed'>  $reads
     * @param  JournalBuilder<Share>  $endedLongAgo
     */
    #[Scope]
    protected function expiredRecords(
        Builder $query,
        array $reads,
        CarbonImmutable $readCutoff,
        JournalBuilder $endedLongAgo,
    ): void {
        $query
            ->where(fn (Builder $read) => $read->whereIn('type', $reads)->where('created_at', '<', $readCutoff))
            ->orWhere(fn (Builder $step) => $step->whereNotIn('type', $reads)->whereIn('share_id', $endedLongAgo));
    }

    /**
     * The share the record belongs to.
     *
     * @return BelongsTo<Share, $this>
     */
    public function share(): BelongsTo
    {
        return $this->belongsTo(Share::class, 'share_id');
    }

    private function record(ShareAuditType $type, ActorReference $actor, string|null $reasonCode = null): void
    {
        $this->type = $type;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->reason_code = $reasonCode;
        $this->save();
    }
}

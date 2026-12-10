<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Resources\ShareMemberResource;
use App\Deprecated\Sharing\Support\Share\ConsumedPreview;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Support\Concerns\InsertsRecordSets;
use App\Deprecated\Support\Concerns\OrdersById;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Sharing\Models\Share;

/**
 * @property string $id
 * @property string $share_id
 * @property int $scope_version
 * @property string $link_id
 * @property string $source_type
 * @property string $source_id
 * @property string $target_type
 * @property string $target_id
 * @property CarbonImmutable|null $invalidated_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Link $link
 * @property-read RecordMetadata $record_metadata
 * @property-read Share $share
 * @property-read RecordIdentity $target
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShareMember extends JournalModel
{
    use InsertsRecordSets;
    use Linkable;
    use OrdersById;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope_version' => 'integer',
            'invalidated_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Approves each target the preview selected, linked from its source, at the share's current scope version, in one
     * insert.
     *
     * @return list<string> the ids of the rows written
     */
    public static function createMany(Share $share, ConsumedPreview $consumed): array
    {
        $members = [];

        foreach ($consumed->selection as $target) {
            $source = $consumed->candidates->sourceOf($target);
            $member = new self();
            $member->recordSelection($share, $target, $source);
            $members[] = $member;
        }

        return self::insertRecords($members);
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the member's approval; a link made again has a new id, so only a refreshed scope approves it.
     */
    public function invalidateAt(CarbonImmutable $at): void
    {
        $this->invalidated_at = $at;
        $this->save();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the member rests on the link and is still approved.
     */
    public function restsOnApprovedLink(string $linkId): bool
    {
        return $this->link_id === $linkId && $this->invalidated_at === null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareMemberResource
    {
        return ShareMemberResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RecordIdentity, never>
     */
    protected function target(): Attribute
    {
        return Accessor::get(fn () => new RecordIdentity($this->target_type, $this->target_id));
    }

    // ----------[ Internals ]----------

    private function recordSelection(Share $share, ShareSelectedTarget $target, RecordIdentity $source): void
    {
        $this->share_id = $share->id;
        $this->scope_version = $share->scope_version;
        $this->link_id = $target->linkId;
        $this->source_type = $source->type;
        $this->source_id = $source->id;
        $this->target_type = $target->record->type;
        $this->target_id = $target->record->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The members of one version of the share's scope.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofScopeVersion(Builder $query, int $version): void
    {
        $query->where('scope_version', $version);
    }

    /**
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function onLinks(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('link_id', $flatIds);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromSource(Builder $query, RecordIdentity $source): void
    {
        $query->where('source_type', $source->type)->where('source_id', $source->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function targeting(Builder $query, RecordIdentity $record): void
    {
        $query->where('target_type', $record->type)->where('target_id', $record->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillApproved(Builder $query): void
    {
        $query->whereNull('invalidated_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofShare(Builder $query, Share $share): void
    {
        $query->where('share_id', $share->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofScope(Builder $query, Share $share): void
    {
        $query->where('share_id', $share->id)->where('scope_version', $share->scope_version);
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

    /**
     * The link the member was approved over.
     *
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }
}

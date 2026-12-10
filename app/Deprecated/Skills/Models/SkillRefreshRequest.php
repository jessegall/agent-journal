<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\Events\SkillRefreshPublished;
use App\Deprecated\Skills\Resources\SkillRefreshRequestResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Skills\Models\SkillRevision;

/**
 * @property string $id
 * @property string $skill_revision_id
 * @property bool $is_retirement
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read SkillRevision $skillRevision
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SkillRefreshRequest extends JournalModel implements RootModel
{
    use Linkable;

    /**
     * The most pending requests one refresh publishes.
     */
    public const int MOST_REQUESTS = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_retirement' => 'boolean',
            'published_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    public static function createForRevision(SkillRevision $revision): void
    {
        self::record($revision, false);
    }

    public static function createForRetirement(SkillRevision $revision): void
    {
        self::record($revision, true);
    }

    // ----------[ Mutations ]----------

    /**
     * Records that the catalogue includes this change.
     */
    public function publish(CarbonImmutable $at): void
    {
        $this->published_at = $at;
        $this->saveAndAssert();
        $this->raise(new SkillRefreshPublished($this->id));
    }

    // ----------[ Getters ]----------

    public function asResource(): SkillRefreshRequestResource
    {
        return SkillRefreshRequestResource::from($this);
    }

    // ----------[ Queries ]----------

    private static function record(SkillRevision $revision, bool $isRetirement): void
    {
        $request = new self();
        $request->skill_revision_id = $revision->id;
        $request->is_retirement = $isRetirement;
        $request->saveAndAssert();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('published_at')->orderBy('id');
    }

    /**
     * The oldest pending requests, as many as one refresh publishes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function pendingBatch(Builder $query): void
    {
        $query->pending()->limit(self::MOST_REQUESTS);
    }

    /**
     * The skill revision the record belongs to.
     *
     * @return BelongsTo<SkillRevision, $this>
     */
    public function skillRevision(): BelongsTo
    {
        return $this->belongsTo(SkillRevision::class, 'skill_revision_id');
    }
}

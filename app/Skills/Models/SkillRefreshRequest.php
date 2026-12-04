<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Skills\Events\SkillRefreshPublished;
use App\Skills\Resources\SkillRefreshRequestResource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $skill_revision_id
 * @property bool $is_retirement
 * @property CarbonImmutable|null $published_at
 *
 * @mixin \Eloquent
 */
final class SkillRefreshRequest extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    private const int PUBLICATION_BATCH_LIMIT = 500;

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

    // ----------[ Transformers ]----------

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

    /**
     * @return list<self>
     */
    public static function findPending(): array
    {
        $requests = self::query()->pending()->limit(self::PUBLICATION_BATCH_LIMIT)->get();

        return array_values($requests->all());
    }

    public static function hasPending(): bool
    {
        return self::query()->pending()->exists();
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
}

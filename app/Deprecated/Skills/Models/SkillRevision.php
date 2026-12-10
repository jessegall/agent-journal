<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\Conditions\StoredConditionData;
use App\Deprecated\Skills\Data\SkillSection;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Exceptions\SkillRevisionImmutable;
use App\Deprecated\Skills\Models\Concerns\Api\SkillRevisionRelationApi;
use App\Deprecated\Skills\Resources\SkillRevisionResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\DataCollection;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Skills\Models\SkillRefreshRequest;
use App\Deprecated\Skills\Models\SkillRequest;

/**
 * @property string $id
 * @property string $skill_id
 * @property int $revision
 * @property string $name
 * @property string $description
 * @property DataCollection<int, SkillSection> $sections
 * @property StoredConditionData $condition
 * @property int $condition_version
 * @property string $author_type
 * @property string $author_id
 * @property string|null $source_key
 * @property string|null $source_digest
 * @property string $input_digest
 * @property CarbonImmutable $created_at
 * @property-read SkillDraft $draft
 * @property-read RecordMetadata $record_metadata
 * @property-read Skill $skill
 * @property-read Collection<int, SkillRefreshRequest> $skillRefreshRequests
 * @property-read int|null $skill_refresh_requests_count
 * @property-read Collection<int, SkillRequest> $skillRequests
 * @property-read int|null $skill_requests_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SkillRevision extends JournalModel
{
    use Linkable;
    use SkillRevisionRelationApi;

    public const null UPDATED_AT = null;

    /**
     * The version of the condition tree format a revision is saved in.
     */
    public const int CONDITION_VERSION = 1;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'sections' => DataCollection::class.':'.SkillSection::class,
            'condition' => StoredConditionData::class,
            'condition_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $revision) => $revision->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * Appends the draft as the skill's next revision, numbered after every earlier one; the caller holds the skill's
     * lock, so two revisions never take one number.
     */
    public static function create(
        Skill $skill,
        SkillDraft $draft,
        SkillCondition $condition,
        ActorReference $author,
        string|null $sourceKey,
        string|null $sourceDigest,
        int $revision,
    ): self {
        $skillRevision = new self();
        $skillRevision->prepare($skill, $draft, $condition, $author, $sourceKey, $sourceDigest, $revision);
        $skillRevision->save();

        return $skillRevision;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SkillRevisionResource
    {
        return SkillRevisionResource::from($this);
    }

    /**
     * The revision's condition, read through the condition tree as it stands today.
     */
    public function conditionThrough(ConditionTree $tree): SkillCondition
    {
        return $tree->hydrate($this->condition->toArray());
    }

    // ----------[ Accessors ]----------

    /**
     * The revision's content as a draft, as a restore submits it again.
     *
     * @return Attribute<SkillDraft, never>
     */
    protected function draft(): Attribute
    {
        return Accessor::get(fn () => $this->skillDraft());
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<SkillRefreshRequest, $this>
     */
    public function skillRefreshRequests(): HasMany
    {
        return $this->hasMany(SkillRefreshRequest::class, 'skill_revision_id');
    }

    /**
     * @return HasMany<SkillRequest, $this>
     */
    public function skillRequests(): HasMany
    {
        return $this->hasMany(SkillRequest::class, 'skill_revision_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses every edit: a revision stays as it was written.
     *
     * @throws SkillRevisionImmutable
     */
    private function assertUnedited(): never
    {
        throw SkillRevisionImmutable::for($this->id);
    }

    // ----------[ Internals ]----------

    private function skillDraft(): SkillDraft
    {
        $sections = array_map(
            fn (SkillSection $section) => new SectionDraft($section->key, $section->heading, $section->storedText()),
            $this->sections->items(),
        );

        return new SkillDraft($this->name, $this->description, $sections, $this->condition->toJson());
    }

    private function prepare(
        Skill $skill,
        SkillDraft $draft,
        SkillCondition $condition,
        ActorReference $author,
        string|null $sourceKey,
        string|null $sourceDigest,
        int $revision,
    ): void {
        $this->skill_id = $skill->id;
        $this->revision = $revision;
        $this->name = $draft->name;
        $this->description = $draft->description;
        $sections = array_map(fn (SectionDraft $section) => $section->toSection(), $draft->sections);
        $this->sections = SkillSection::collect($sections, DataCollection::class);
        $this->condition = StoredConditionData::from($condition->toArray());
        $this->condition_version = self::CONDITION_VERSION;
        $this->author_type = $author->type;
        $this->author_id = $author->id;
        $this->source_key = $sourceKey;
        $this->source_digest = $sourceDigest;
        $this->input_digest = $draft->digest();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSkill(Builder $query, Skill $skill): void
    {
        $query->where('skill_id', $skill->id);
    }

    /**
     * The revision of that number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atRevision(Builder $query, int $revision): void
    {
        $query->where('revision', $revision);
    }

    /**
     * The skill the record belongs to.
     *
     * @return BelongsTo<Skill, $this>
     */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'skill_id');
    }
}

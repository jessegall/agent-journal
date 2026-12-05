<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Skills\ConditionTree;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\Conditions\StoredConditionData;
use App\Skills\Data\SkillSection;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Exceptions\SkillRevisionImmutable;
use App\Skills\Resources\SkillRevisionResource;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Spatie\LaravelData\DataCollection;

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
 * @property-read mixed $draft
 *
 * @mixin \Eloquent
 */
final class SkillRevision extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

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
    ): self {
        $skillRevision = new self();
        $skillRevision->prepare($skill, $draft, $condition, $author, $sourceKey, $sourceDigest);
        $skillRevision->save();

        return $skillRevision;
    }

    // ----------[ Transformers ]----------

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
    ): void {
        $this->skill_id = $skill->id;
        $this->revision = self::resolveNextRevision($skill);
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

    // ----------[ Queries ]----------

    public static function findCurrentOf(Skill $skill): self
    {
        return self::query()->ofSkill($skill)->whereKey($skill->current_revision_id)->firstOrFail();
    }

    /**
     * The current revision of each of these skills, by skill id, in one query; a skill without one is left out.
     *
     * @param  list<Skill>  $skills
     * @return array<string, self>
     */
    public static function findCurrentOfEach(array $skills): array
    {
        $revisionIds = array_map(fn (Skill $skill) => $skill->current_revision_id, $skills);
        $currentIds = array_filter($revisionIds);
        $ids = array_values($currentIds);

        if ($ids === []) {
            return [];
        }

        return self::query()->whereKey($ids)->get()->keyBy('skill_id')->all();
    }

    public static function findNumbered(Skill $skill, int $revision): self
    {
        return self::query()->ofSkill($skill)->atRevision($revision)->firstOrFail();
    }

    /**
     * The skill's revisions, newest first.
     *
     * @return list<self>
     */
    public static function findHistoryOf(Skill $skill, int $limit): array
    {
        return array_values(self::query()->ofSkill($skill)->newestRevisionFirst()->limit($limit)->get()->all());
    }

    /**
     * The revision the skill's next draft takes: one past its newest.
     */
    public static function resolveNextRevision(Skill $skill): int
    {
        return (int) self::query()->ofSkill($skill)->max('revision') + 1;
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
     * The revisions newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestRevisionFirst(Builder $query): void
    {
        $query->orderByDesc('revision');
    }
}

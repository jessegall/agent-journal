<?php

declare(strict_types=1);

namespace App\Records\Models;

use App\Mcp\Concerns\Linkable;
use App\Records\Events\NumberGroupRetired;
use App\Records\Events\NumberTaken;
use App\Records\Exceptions\NumberLimitReached;
use App\Records\Models\Concerns\Api\NumberGroupRelationApi;
use App\Records\Resources\NumberGroupResource;
use App\Sharing\Models\Share;
use App\Skills\Models\Skill;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Models\LibraryEntry;
use Domain\Documents\Models\Report;
use Domain\Memory\Models\Memory;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Rules\Models\Rule;
use Domain\Sequences\Models\SequenceRun;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $holder_type
 * @property string $holder_id
 * @property string $record_type
 * @property int $last_number
 * @property CarbonImmutable|null $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class NumberGroup extends JournalModel implements RootModel
{
    use Linkable;
    use NumberGroupRelationApi;

    /**
     * The highest number a group hands out, the largest signed bigint.
     */
    public const int LAST_NUMBER_LIMIT = PHP_INT_MAX;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['last_number' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
            'retired_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens the numbering of one record type for one holder.
     */
    public static function create(string $holderType, string $holderId, string $recordType): self
    {
        $numberGroup = new self();
        $numberGroup->holder_type = $holderType;
        $numberGroup->holder_id = $holderId;
        $numberGroup->record_type = $recordType;
        $numberGroup->saveAndAssert();

        return $numberGroup;
    }

    /**
     * The group's locked record, or its new record when the holder has no group for this type.
     */
    public static function createForHolder(string $holderType, string $holderId, string $recordType): self
    {
        $group = new self();

        return $group->newQuery()->locked()->forRecords($holderType, $holderId, $recordType)->first()
            ?? self::create($holderType, $holderId, $recordType);
    }

    /**
     * The journal's locked group for one record type, opened when the journal has none yet.
     */
    public static function createForJournal(string $recordType): self
    {
        $journal = GlobalGroup::findJournal();

        return self::createForHolder($journal->getMorphClass(), $journal->id, $recordType);
    }

    // ----------[ Mutations ]----------

    /**
     * Hands out the next number of the group; the caller holds the group's row lock inside a bus command.
     */
    public function takeNumber(): int
    {
        $this->assertNumberLeft();

        $this->last_number++;
        $this->saveAndAssert();
        $this->raise(new NumberTaken($this->id, $this->last_number));

        return $this->last_number;
    }

    /**
     * Marks the group's holder as deleted; the group and its last number stay.
     */
    public function retire(): void
    {
        $this->retired_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new NumberGroupRetired($this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): NumberGroupResource
    {
        return NumberGroupResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a number past the group's limit.
     *
     * @throws NumberLimitReached
     */
    private function assertNumberLeft(): void
    {
        if ($this->last_number >= self::LAST_NUMBER_LIMIT) {
            throw NumberLimitReached::for($this);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forRecords(Builder $query, string $holderType, string $holderId, string $recordType): void
    {
        $query->where(['holder_type' => $holderType, 'holder_id' => $holderId, 'record_type' => $recordType]);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $this->ofJournal($query, $name);
    }

    /**
     * The journal's group for one record type, its holder read by name inside the same statement.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofJournal(Builder $query, string $recordType): void
    {
        $query->where('holder_type', new GlobalGroup()->getMorphClass())
            ->whereIn('holder_id', GlobalGroup::query()->named(GlobalGroup::JOURNAL)->keys())
            ->where('record_type', $recordType);
    }

    /**
     * The document revisions of the record.
     *
     * @return HasMany<DocumentRevision, $this>
     */
    public function documentRevisions(): HasMany
    {
        return $this->hasMany(DocumentRevision::class, 'number_group_id');
    }

    /**
     * The documents of the record.
     *
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'number_group_id');
    }

    /**
     * The library entries of the record.
     *
     * @return HasMany<LibraryEntry, $this>
     */
    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class, 'number_group_id');
    }

    /**
     * The memories of the record.
     *
     * @return HasMany<Memory, $this>
     */
    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class, 'number_group_id');
    }

    /**
     * The phases of the record.
     *
     * @return HasMany<Phase, $this>
     */
    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class, 'number_group_id');
    }

    /**
     * The plans of the record.
     *
     * @return HasMany<Plan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class, 'number_group_id');
    }

    /**
     * The reports of the record.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'number_group_id');
    }

    /**
     * The rules of the record.
     *
     * @return HasMany<Rule, $this>
     */
    public function rules(): HasMany
    {
        return $this->hasMany(Rule::class, 'number_group_id');
    }

    /**
     * The sequence runs of the record.
     *
     * @return HasMany<SequenceRun, $this>
     */
    public function sequenceRuns(): HasMany
    {
        return $this->hasMany(SequenceRun::class, 'number_group_id');
    }

    /**
     * The shares of the record.
     *
     * @return HasMany<Share, $this>
     */
    public function shares(): HasMany
    {
        return $this->hasMany(Share::class, 'number_group_id');
    }

    /**
     * The skills of the record.
     *
     * @return HasMany<Skill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class, 'number_group_id');
    }

    /**
     * The tasks of the record.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'number_group_id');
    }
}

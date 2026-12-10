<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Events\NumberGroupRetired;
use App\Deprecated\Records\Events\NumberTaken;
use App\Deprecated\Records\Exceptions\NumberLimitReached;
use App\Deprecated\Records\Models\Concerns\Api\NumberGroupRelationApi;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Records\Resources\NumberGroupResource;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Skills\Models\Skill;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Deprecated\Records\Models\GlobalGroup;

/**
 * @property string $id
 * @property string $holder_type
 * @property string $holder_id
 * @property string $record_type
 * @property int $last_number
 * @property CarbonImmutable|null $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, Share> $shares
 * @property-read int|null $shares_count
 * @property-read Collection<int, Skill> $skills
 * @property-read int|null $skills_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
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
    public static function createForJournal(GlobalGroup $journal, string $recordType): self
    {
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
    #[Scope, ResolverNarrowing]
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
}

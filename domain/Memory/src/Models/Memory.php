<?php

declare(strict_types=1);

namespace Domain\Memory\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Concerns\SharedWithItsUser;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\MemoryActionsData;
use Domain\Memory\Data\MemoryListItemData;
use Domain\Memory\Data\MemoryReaderData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Events\MemoriesFaded;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Text an agent needs after its context is compacted, kept while its weight lasts. The root of the Memory domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property int $weight
 * @property MemoryStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> active()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> faded()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forPanelList()
 * @method static \App\Engine\Domains\ModelQuery<static> heaviestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> held()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> outsideIds(list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> permanent()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('memories')]
#[Searchable('text')]
#[LeadingActionSignal]
#[SequenceNumber('number')]
#[ReloadSignal(MemoryEvent::class)]
#[FoundAs(Icon::Bulb, 'memory.search.memory')]
#[Mentionable(['memory'], ['number' => ColumnMatch::Number])]
#[WrittenBy]
final class Memory extends RootModel implements
    ActionableRecord,
    ListedRecord,
    PrivateRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use SharedWithItsUser;

    protected const string WORDS_COLUMN = 'text';

    private const int WEIGHT_LOWEST = 0;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => MemoryStatus::Active];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['status' => MemoryStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new memory with the next memory number.
     */
    public static function create(Actor $actor, CreateMemoryData $data): self
    {
        $memory = new self();

        $memory->setActor($actor);
        $memory->fillFromData($data);

        $memory->save();

        $memory->raise(new MemoryCreated($memory->id, $memory->number, $memory->actor_id, $memory->text));

        return $memory;
    }

    /**
     * Gives each of the actor's memories its weight from the data, raises one event for them all, and gives back the ids
     * of the memories it weighed, an unchanged weight included.
     *
     * @param  Actor  $actor
     * @param  list<self>  $memories
     * @param  WeighMemoriesData  $data
     * @return list<string>
     */
    public static function weigh(Actor $actor, array $memories, WeighMemoriesData $data): array
    {
        $memoryIds = [];

        foreach ($memories as $memory) {
            if ($memory->weighWith($data)) {
                $memoryIds[] = $memory->id;
            }
        }

        $actorId = $actor->actorId();

        new self()->raise(new MemoriesWeighed($actorId, $memoryIds));

        return $memoryIds;
    }

    // ----------[ Mutations ]----------

    /**
     * Drops all the actor's memories after the actor has been deleted.
     */
    public static function deleteAllFor(string $actorId): void
    {
        foreach (self::query()->forActorId($actorId)->inPartsById() as $memory) {
            $memory->delete();
        }
    }

    /**
     * Changes the memory by the given values and raises its update event.
     */
    public function updateWith(UpdateMemoryData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new MemoryUpdated($this->id, $this->number, $this->actor_id, $this->text));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new MemoryDeleted($this->id, $this->number, $this->actor_id));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * Takes one weight from each of the actor's active memories and fades the ones already at weight 0; gives them all.
     *
     * @param  Actor  $actor
     * @return list<self>
     */
    public static function fadeMemoriesOf(Actor $actor): array
    {
        $actorId = $actor->actorId();
        $memories = self::query()->forActor($actorId)->active()->inPartsById()->collect()->values()->all();
        $memoryIds = array_map(static fn (self $memory): string => $memory->id, $memories);
        $fadedIds = [];

        foreach ($memories as $memory) {
            if ($memory->fadeOnce()) {
                $fadedIds[] = $memory->id;
            }
        }

        self::announceFaded($actorId, $memoryIds, $fadedIds);

        return $memories;
    }

    /**
     * Where the memory stands: its weight, or that it faded or is permanent.
     */
    public function standing(): string
    {
        if ($this->status->is(MemoryStatus::Active)) {
            return __('memory.standing.weight', ['weight' => $this->weight]);
        }

        return $this->status->label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        $hit = SearchHit::of($this, 'memories.show', "#{$this->number} {$this->text}");

        if ($this->status->is(MemoryStatus::Active)) {
            return $hit;
        }

        return $hit->withLine($this->status->label());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MemoryResource
    {
        return MemoryResource::from($this);
    }

    /**
     * The memory with its status, its weight and its text.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return MemoryReaderData::from($this);
    }

    /**
     * A memory as an item of the memories list, with its number, text and status.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return MemoryListItemData::from($this);
    }

    /**
     * The memory's actions: deleting it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return MemoryActionsData::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Lowers the memory's weight by one, or fades it once it is at the lowest; gives whether it faded.
     */
    private function fadeOnce(): bool
    {
        $isFading = $this->weight <= self::WEIGHT_LOWEST;

        if ($isFading) {
            $this->status = MemoryStatus::Faded;
        } else {
            $this->weight--;
        }

        $this->save();

        return $isFading;
    }

    /**
     * Gives the memory the weight the data names for it, when it names one; gives whether it did.
     */
    private function weighWith(WeighMemoriesData $data): bool
    {
        $weight = $data->weightOf($this->id);

        if ($weight->isEmpty()) {
            return false;
        }

        $this->weight = $weight->get();

        $this->save();

        return true;
    }

    /**
     * Raises that the actor's memories lost a weight and some faded.
     *
     * @param  string  $actorId
     * @param  list<string>  $memoryIds
     * @param  list<string>  $fadedIds
     */
    private static function announceFaded(string $actorId, array $memoryIds, array $fadedIds): void
    {
        new self()->raise(new MemoriesFaded($actorId, $memoryIds, $fadedIds));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the memories of these actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the memories to those of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Leaves out the memories of the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function outsideIds(Builder $query, array $ids): void
    {
        $query->whereNotIn('id', $ids);
    }

    /**
     * Limits the memories to those still active, which fade and are weighed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', MemoryStatus::Active->value);
    }

    /**
     * Limits the memories to those the agent still holds: the active ones and the permanent ones.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function held(Builder $query): void
    {
        $query->whereNot('status', MemoryStatus::Faded->value);
    }

    /**
     * Limits the memories to those that never fade.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function permanent(Builder $query): void
    {
        $query->where('status', MemoryStatus::Permanent->value);
    }

    /**
     * Limits the memories to those that faded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function faded(Builder $query): void
    {
        $query->where('status', MemoryStatus::Faded->value);
    }

    /**
     * Orders the memories with the permanent ones first, then the heaviest first, then by number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heaviestFirst(Builder $query): void
    {
        $query->orderByRaw('status = ? desc', [MemoryStatus::Permanent->value])
            ->orderByDesc('weight')
            ->orderBy('number');
    }

    /**
     * Gives the memories with only what an item of a list shows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPanelList(Builder $query): void
    {
        $query->select(['id', 'number', 'text', 'status', 'weight']);
    }
}

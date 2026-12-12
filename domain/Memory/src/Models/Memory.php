<?php

declare(strict_types=1);

namespace Domain\Memory\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Events\MemoriesFaded;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\Exceptions\MemoryRefused;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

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
 * @method static \App\Engine\Domains\ModelQuery<static> heaviestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumbers(list<int> $numbers)
 *
 * @mixin \Eloquent
 */
#[Table('memories')]
final class Memory extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'text';

    private const int TEXT_MAX_LENGTH = 400;

    private const int WEIGHT_LOWEST = 0;

    private const int WEIGHT_HIGHEST = 9;

    private const string READER_STATUS = 'Status';

    private const string READER_WEIGHT = 'Weight';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => MemoryStatus::Active->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => MemoryStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new memory with the next memory number.
     */
    public static function create(Actor $actor, CreateMemoryData $data): self
    {
        $label = trim($data->text);
        self::assertValidText($label);
        self::assertValidWeight($data->weight);

        $memory = new self();
        $memory->actor_id = $actor->getKey();
        $memory->number = NumberAllocator::of(self::class)->next();
        $memory->text = $label;
        $memory->weight = $data->weight;
        $memory->save();
        $memory->raise(new MemoryCreated($memory->id, $memory->number, $memory->actor_id, $memory->text));

        return $memory;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the memory by the given values and raises its update event.
     */
    public function updateWith(UpdateMemoryData $data): void
    {
        if (! $data->text instanceof Optional) {
            $this->text = trim($data->text);
            self::assertValidText($this->text);
        }

        if (! $data->weight instanceof Optional) {
            self::assertValidWeight($data->weight);
            $this->weight = $data->weight;
        }

        if (! $data->status instanceof Optional) {
            $this->assertCanChangeTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new MemoryUpdated($this->id, $this->number, $this->actor_id, $this->text));
    }

    /**
     * Gives each of the actor's memories its weight from the data and raises one event for them all.
     *
     * @param  list<self>  $memories
     */
    public static function weigh(Actor $actor, array $memories, WeighMemoriesData $data): void
    {
        $memoryIds = [];

        foreach ($memories as $memory) {
            if ($memory->weighWith($actor, $data)) {
                $memoryIds[] = $memory->id;
            }
        }

        $actorId = $actor->getKey();
        new self()->raise(new MemoriesWeighed($actorId, $memoryIds));
    }

    /**
     * Takes one weight from each active memory of the actor and fades the ones already at weight 0.
     */
    public static function fadeMemoriesOf(Actor $actor): void
    {
        $actorId = $actor->getKey();
        $memories = self::query()->ofActor($actorId)->active()->lockForUpdate()->get();
        $memoryIds = $memories->map(static fn (self $memory) => $memory->id)->values()->all();
        $fadedIds = [];

        foreach ($memories as $memory) {
            if ($memory->fadeOnce()) {
                $fadedIds[] = $memory->id;
            }
        }

        self::announceFaded($actorId, $memoryIds, $fadedIds);
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new MemoryDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): MemoryResource
    {
        return MemoryResource::from($this);
    }

    /**
     * The memory with its status, its weight and its text.
     */
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled("Memory {$this->number}")
            ->withField(self::READER_STATUS, $this->status->value)
            ->withField(self::READER_WEIGHT, (string) $this->weight)
            ->withBody($this->text);
    }

    /**
     * A memory as an item of the memories list, with its number, text and status.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('memories.show', $this->id);
        $standing = $this->status === MemoryStatus::Faded ? 'Faded' : "Weight {$this->weight}";
        $line = "Memory {$this->number} · {$standing}";

        return ListPageItemData::of($this->id, $this->text, Icon::Bulb, $href)
            ->withLine($line);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the memory has ended.
     */
    private function assertCanChangeTo(MemoryStatus $status): void
    {
        $this->status->assertCanChangeTo($status, fn () => MemoryRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a weight outside 0 to 9.
     */
    private static function assertValidWeight(int $weight): void
    {
        if (self::isOutOfRange($weight)) {
            throw MemoryRefused::invalidWeight($weight);
        }
    }

    /**
     * Refuses a memory that belongs to another actor.
     */
    private function assertOwnedBy(Actor $actor): void
    {
        if ($this->isDifferentActor($actor)) {
            throw MemoryRefused::notOwned($this->number);
        }
    }

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        RequiredText::assertFits($value, self::TEXT_MAX_LENGTH, MemoryRefused::invalidText(...));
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
    private function weighWith(Actor $actor, WeighMemoriesData $data): bool
    {
        $this->assertOwnedBy($actor);
        $weight = $data->weightOf($this->id);

        if ($weight === null) {
            return false;
        }

        self::assertValidWeight($weight);
        $this->weight = $weight;
        $this->save();

        return true;
    }

    /**
     * Raises that the actor's memories lost a weight and some faded.
     *
     * @param  list<string>  $memoryIds
     * @param  list<string>  $fadedIds
     */
    private static function announceFaded(string $actorId, array $memoryIds, array $fadedIds): void
    {
        new self()->raise(new MemoriesFaded($actorId, $memoryIds, $fadedIds));
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the memories by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Limits the memories to those of the actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the memories to those still active.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', MemoryStatus::Active->value);
    }

    /**
     * Orders the memories heaviest first, then by number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heaviestFirst(Builder $query): void
    {
        $query->orderByDesc('weight')->orderBy('number');
    }

    /**
     * Limits the memories to the one with the number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withNumber(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * Keeps the memories of the numbers.
     *
     * @param  Builder<self>  $query
     * @param  list<int>  $numbers
     */
    #[Scope]
    protected function withNumbers(Builder $query, array $numbers): void
    {
        $query->whereIn('number', $numbers);
    }

    /**
     * Whether the weight lies outside the allowed range.
     */
    private static function isOutOfRange(int $weight): bool
    {
        return $weight < self::WEIGHT_LOWEST || $weight > self::WEIGHT_HIGHEST;
    }

    /**
     * Whether the actor is not the one who wrote it.
     */
    private function isDifferentActor(Actor $actor): bool
    {
        return $this->actor_id !== $actor->getKey();
    }
}

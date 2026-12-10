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
use App\Http\Pages\Contracts\ShowsAsListItem;
use App\Http\Pages\Contracts\ShowsAsRecordReader;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\Exceptions\MemoryRefused;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 */
#[Table('memories')]
final class Memory extends RootModel implements ShowsAsListItem, ShowsAsRecordReader
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'text';

    private const int TEXT_MAX_LENGTH = 400;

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
        return ['status' => MemoryStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new memory with the next memory number.
     */
    public static function create(Actor $actor, CreateMemoryData $data): self
    {
        $label = trim($data->text);
        self::assertValidText($label);

        $memory = new self();
        $memory->actor_id = $actor->getKey();
        $memory->number = NumberAllocator::of(self::class)->next();
        $memory->text = $label;
        $memory->weight = $data->weight;
        $memory->save();
        $memory->raise(new MemoryCreated($memory->id, $memory->number));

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
            $this->weight = $data->weight;
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayMoveTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new MemoryUpdated($this->id, $this->number));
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
        return ListPageItemData::of($this->id, "#{$this->number} {$this->text}", Icon::Memory, route('memories.show', $this->id))
            ->withLine($this->status->value);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the memory has ended.
     */
    private function assertMayMoveTo(MemoryStatus $status): void
    {
        $this->status->assertMayMoveTo($status, fn () => MemoryRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        RequiredText::assertFits($value, self::TEXT_MAX_LENGTH, MemoryRefused::invalidText(...));
    }

    // ----------[ Internals ]----------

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
}

<?php

declare(strict_types=1);

namespace Domain\Memory\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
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
 * Something an agent must still know after its context is compacted, kept while its weight lasts. The root of the Memory domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property int $weight
 * @property MemoryStatus $status
 */
#[Table('memories')]
final class Memory extends RootModel
{
    private const int TEXT_MAX_LENGTH = 400;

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
        $memory->number = self::nextNumber();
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the memory has ended.
     */
    private function assertMayMoveTo(MemoryStatus $status): void
    {
        if ($this->status->isEnded() && $status !== $this->status) {
            throw MemoryRefused::ended($this->number, $status->value);
        }
    }

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::TEXT_MAX_LENGTH) {
            throw MemoryRefused::invalidText($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the memory sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('memories_number_seq') as number");

        return (int) $next->number;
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
     * Keeps the memories whose text holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('text', '%'.$words.'%');
    }
}

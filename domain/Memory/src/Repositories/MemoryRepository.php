<?php

declare(strict_types=1);

namespace Domain\Memory\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Records\Exceptions\RecordUnavailable;
use Domain\Memory\Contracts\MemoryRepository as MemoryResolverContract;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\MemoryPage;
use Domain\Memory\Models\Memory;

/**
 * Reads one page of the memories of this request's actor, heaviest first.
 */
final readonly class MemoryRepository implements MemoryResolverContract
{
    public function __construct(private CurrentActor $actors) {}

    public function owned(int $page): MemoryPage
    {
        $owner = $this->actors->actor();
        $query = Memory::query()->ownedBy($owner);
        $total = $query->clone()->count();

        $cards = $query->orderByDesc('weight')->orderBy('id')->forPage(
            $page,
            self::PER_PAGE,
        )->limit(self::PER_PAGE)->get()
            ->map(fn (Memory $memory) => self::cardOf($memory))
            ->all();

        return new MemoryPage(array_values($cards), $page, self::PER_PAGE, $total);
    }

    public function memory(string $memoryId): MemoryCard
    {
        $memory = Memory::query()->ownedBy($this->actors->actor())->whereKey($memoryId)->first();

        if ($memory !== null) {
            return self::cardOf($memory);
        }

        throw RecordUnavailable::forModel(Memory::class, $memoryId);
    }

    private static function cardOf(Memory $memory): MemoryCard
    {
        return new MemoryCard($memory->id, $memory->number, $memory->text, $memory->weight, $memory->revision);
    }
}

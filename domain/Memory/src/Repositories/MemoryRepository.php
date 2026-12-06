<?php

declare(strict_types=1);

namespace Domain\Memory\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Memory\Contracts\MemoryRepository as MemoryResolverContract;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\MemoryPage;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;

/**
 * Reads one page of the memories of this request's actor, heaviest first.
 */
final readonly class MemoryRepository implements MemoryResolverContract
{
    public function __construct(
        private CurrentActor $actors,
        #[Resolver]
        private MemoryResolver $memoryResolver,
    ) {}

    public function owned(int $page): MemoryPage
    {
        $owner = $this->actors->actor();
        $total = $this->memoryResolver->countOwned($owner)->resolve();
        $memories = $this->memoryResolver->ownedPage($owner, $page, self::PER_PAGE)->many()->resolve();
        $cards = $memories->map(self::cardOf(...))->all();

        return new MemoryPage(array_values($cards), $page, self::PER_PAGE, $total);
    }

    public function memory(string $memoryId): MemoryCard
    {
        $owner = $this->actors->actor();
        $unavailable = RecordUnavailable::forModel(Memory::class, $memoryId);
        $memory = $this->memoryResolver->ownedWithId($owner, $memoryId)->refusing($unavailable)->one()->resolve();

        return self::cardOf($memory);
    }

    private static function cardOf(Memory $memory): MemoryCard
    {
        return new MemoryCard($memory->id, $memory->number, $memory->text, $memory->weight, $memory->revision);
    }
}

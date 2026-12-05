<?php

declare(strict_types=1);

namespace Domain\Memory\Contracts;

use App\Records\Exceptions\RecordUnavailable;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\MemoryPage;

/**
 * Reads the calling actor's own memories, 50 to a page; nobody reads another actor's.
 */
interface MemoryRepository
{
    public const int PER_PAGE = 50;

    /**
     * One page of the current agent's own memories.
     */
    public function owned(int $page): MemoryPage;

    /**
     * The caller's own memory with its revision; a missing or another actor's memory is unavailable.
     *
     * @throws RecordUnavailable
     */
    public function memory(string $memoryId): MemoryCard;
}

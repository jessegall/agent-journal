<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Memory\Models\Memory;

/**
 * Something happened to a memory.
 */
#[PlacedIn(Memory::class, 'memoryId')]
#[PlacedIn(Memory::class, 'memoryIds')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface MemoryEvent extends BusMessage {}

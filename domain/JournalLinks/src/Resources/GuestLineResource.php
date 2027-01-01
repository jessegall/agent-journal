<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Data\JournalResource;

/**
 * A line of a chat that guests may read as it is sent out: its id alone.
 */
final class GuestLineResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}

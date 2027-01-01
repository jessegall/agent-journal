<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Data\JournalResource;

/**
 * Someone who joined a chat as a guest, as it is sent out: the id alone.
 */
final class GuestResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}

<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Data\JournalResource;

/**
 * What a guest asked the journal to do, as it is sent out: the id alone.
 */
final class GuestRequestResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}

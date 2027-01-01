<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Data\JournalResource;

/**
 * The lease of the guest program's address as it is sent out: its id alone.
 */
final class GuestLeaseResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}

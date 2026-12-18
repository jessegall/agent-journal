<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src;

use App\Engine\Data\JournalResource;

/**
 * A lamp as it is sent out.
 */
final class LampResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $ownerId,
        public readonly bool $isLit = false,
    ) {}
}

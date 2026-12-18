<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdProperties;

use App\Engine\Data\JournalResource;

/**
 * A Resource is made from its model alone, so its ids carry no rule.
 */
final class NoteResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
    ) {}
}

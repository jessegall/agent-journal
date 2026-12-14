<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases\Resources;

use App\Engine\Data\JournalResource;

/**
 * What a shelf's asResource() gives, which another stored value does not turn into a Data.
 */
final class ShelfResource extends JournalResource
{
    public function __construct(public readonly int $width) {}
}

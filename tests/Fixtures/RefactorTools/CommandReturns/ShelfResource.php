<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Data\JournalResource;

/**
 * What a shelf gives back.
 */
final class ShelfResource extends JournalResource
{
    public function __construct(public string $id) {}
}

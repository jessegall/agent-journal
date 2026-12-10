<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use Spatie\LaravelData\Resource;

/**
 * A shelf or a book as the test domain sends it out.
 */
final class ShelfResource extends Resource
{
    public function __construct(public readonly string $id, public readonly string $label) {}
}

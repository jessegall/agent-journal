<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use Spatie\LaravelData\Data;

/**
 * What a fixture loader of the clientDeclaration reads by: the record whose rows it gives.
 */
final class VisibleItemInput extends Data
{
    public function __construct(public readonly string $recordId) {}
}

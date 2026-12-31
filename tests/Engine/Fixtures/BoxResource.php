<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Attributes\Generated;
use Spatie\LaravelData\Resource;

/**
 * A box or a book as the test domain sends it out.
 */
#[Generated('resource-shapes')]
final class BoxResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
    ) {}
}

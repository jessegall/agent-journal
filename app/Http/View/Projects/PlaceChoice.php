<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One place an agent can be assigned to work in a project: the key the access route takes and the words it reads as.
 */
#[TypeScript]
final class PlaceChoice extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}
}

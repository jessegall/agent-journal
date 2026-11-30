<?php

declare(strict_types=1);

namespace App\Navigation\Data\Pages;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section a slot shows, such as Home's bar or a domain's own slot: the optional prop that carries its result.
 */
#[TypeScript]
final class SlotSectionData extends Data
{
    public function __construct(
        public readonly string $propName,
    ) {}
}

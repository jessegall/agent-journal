<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One piece of work a delegated job left, as its Work tab lists it: what it is and how it stands.
 */
#[TypeScript]
final class SubagentEvidenceData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $standing,
    ) {}
}

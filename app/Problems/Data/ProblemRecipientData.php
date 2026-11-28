<?php

declare(strict_types=1);

namespace App\Problems\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent the owner may hand a problem to: its label, its state in words and the session it runs now.
 */
#[TypeScript]
final class ProblemRecipientData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $state,
        public readonly string|null $expectedSessionId,
    ) {}
}

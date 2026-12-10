<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Domain\Problems\Enums\ProblemType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The subject a problem is about, such as one host's release: its key holds at most one active occurrence.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemSubject extends Data
{
    public function __construct(
        public readonly ProblemType $type,
        public readonly string $id,
    ) {}

    public function key(): string
    {
        return "{$this->type->value}:{$this->id}";
    }
}

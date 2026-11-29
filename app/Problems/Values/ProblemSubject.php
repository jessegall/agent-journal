<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\ProblemType;
use Spatie\LaravelData\Data;

/**
 * The subject a problem is about, such as one host's release: its key holds at most one active occurrence.
 */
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

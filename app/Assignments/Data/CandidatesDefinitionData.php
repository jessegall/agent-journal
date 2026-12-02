<?php

declare(strict_types=1);

namespace App\Assignments\Data;

use App\Assignments\CandidatesDefinition;
use Spatie\LaravelData\Data;

/**
 * One candidates a record type may be drawn from: the key to choose it by, and its label.
 */
final class CandidatesDefinitionData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

    public static function of(CandidatesDefinition $candidates): self
    {
        return new self($candidates->key, $candidates->label);
    }
}

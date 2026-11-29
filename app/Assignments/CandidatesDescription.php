<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Assignments\Enums\CandidatesInputType;

/**
 * What a user reads about candidates: its label, a line of help, and what a reference to it must carry.
 */
final readonly class CandidatesDescription
{
    public function __construct(
        public string $label,
        public string $help,
        public CandidatesInputType $input,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Shell\Dtos\ProofSample;

/**
 * One sample a proof manifest lists: its output file, the exit status it ended with and the branch it proves.
 *
 * @deprecated
 */
final class ListedProofSample extends Dto
{
    public function __construct(
        public readonly string $file,
        public readonly int $exit,
        public readonly string $proves,
    ) {}

    public function sample(): ProofSample
    {
        return new ProofSample($this->file, $this->exit, $this->proves);
    }
}

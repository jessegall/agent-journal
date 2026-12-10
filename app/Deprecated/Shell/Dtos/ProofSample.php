<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Processes\Dtos\SegmentEnd;
use Spatie\LaravelData\Dto;

/**
 * One stored run a shipped reader was proven on: its output file, the exit status it ended with and the branch it
 * proves (passed, findings, or refused for an execution error that must never read as either).
 *
 * @deprecated
 */
final class ProofSample extends Dto
{
    public function __construct(
        public readonly string $file,
        public readonly int $exit,
        public readonly string $proves,
    ) {}

    /**
     * Whether the sample proves a clean or a findings run, the branches a reader is proven on.
     */
    public function provesABranch(): bool
    {
        return $this->proves !== 'refused';
    }

    public function end(): SegmentEnd
    {
        return SegmentEnd::exited($this->exit);
    }
}

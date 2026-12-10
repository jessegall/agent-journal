<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Dtos;

use App\Deprecated\Shell\Enums\WordSegmentType;
use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;

/**
 * One piece of a word with how it was written; text holds what the piece means, without its quotes or backslash.
 *
 * @deprecated
 */
final class WordSegment extends Dto
{
    public function __construct(
        public readonly WordSegmentType $type,
        public readonly string $text,
        public readonly SourceRange $range,
    ) {}

    public function shiftedBy(int $bytes): self
    {
        return clone ($this, ['range' => $this->range->shiftedBy($bytes)]);
    }

    public function isShellTest(): bool
    {
        return $this->type === WordSegmentType::Literal
            && str_starts_with($this->text, '[[ ')
            && str_ends_with($this->text, ']]');
    }

    public function canContainSubstitution(): bool
    {
        return $this->type === WordSegmentType::Expansion || $this->isShellTest();
    }
}

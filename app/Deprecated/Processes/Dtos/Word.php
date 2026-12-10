<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Dtos\WordSegment;
use App\Deprecated\Shell\Enums\WordSegmentType;
use Spatie\LaravelData\Dto;

/**
 * One shell word as its segments in order, so an empty quoted argument or "a"b adjacency is kept.
 *
 * @deprecated
 */
final class Word extends Dto
{
    /**
     * @param  list<WordSegment>  $segments
     */
    public function __construct(
        public readonly array $segments,
        public readonly SourceRange $range,
    ) {}

    /**
     * Whether a segment expands at run time, so the word's text is not known from the source alone.
     */
    public function hasExpansion(): bool
    {
        foreach ($this->segments as $segment) {
            if ($segment->type === WordSegmentType::Expansion) {
                return true;
            }
        }

        return false;
    }

    /**
     * The same word with every position moved by a number of bytes.
     */
    public function shiftedBy(int $bytes): self
    {
        if ($this->hasZeroLength($bytes)) {
            return $this;
        }

        $segments = array_map(fn (WordSegment $segment) => $segment->shiftedBy($bytes), $this->segments);

        return new self($segments, $this->range->shiftedBy($bytes));
    }

    /**
     * The word's text, which only a word without expansions has.
     */
    public function literal(): string|null
    {
        if ($this->hasSingleSegment()) {
            return $this->singleSegmentLiteral();
        }

        if ($this->hasExpansion()) {
            return null;
        }

        $segmentTexts = array_map(fn (WordSegment $segment) => $segment->text, $this->segments);

        return implode('', $segmentTexts);
    }

    /**
     * The same word with each positional parameter ($1 or ${1}) replaced by its bound value as a quoted segment, so a
     * value is one word and never shell text.
     *
     * @param  list<string>  $positional
     */
    public function boundTo(array $positional): self
    {
        if (! $this->hasPositionalWords($positional)) {
            return $this;
        }

        $segments = array_map(fn (WordSegment $segment) => $this->bindSegment($segment, $positional), $this->segments);

        return new self($segments, $this->range);
    }

    /**
     * A positional parameter segment with a bound value becomes that value, single-quoted; any other stays as it is.
     *
     * @param  list<string>  $positional
     */
    private function bindSegment(WordSegment $segment, array $positional): WordSegment
    {
        if ($segment->type !== WordSegmentType::Expansion) {
            return $segment;
        }

        $hasPosition = preg_match('/^\$\{?([1-9])\}?$/', $segment->text, $match) === 1;

        if (! $hasPosition) {
            return $segment;
        }

        $index = (int) $match[1] - 1;

        $hasArgument = isset($positional[$index]);

        if (! $hasArgument) {
            return $segment;
        }

        return new WordSegment(WordSegmentType::SingleQuoted, $positional[$index], $segment->range);
    }

    /**
     * Whether the word starts as NAME= or NAME+=, an assignment before a command.
     */
    public function isAssignment(): bool
    {
        if ($this->hasNoLeadingLiteral()) {
            return false;
        }

        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*\+?=/', $this->segments[0]->text) === 1;
    }

    /**
     * Whether the word is one segment ending in =, the name segment before the ( of an array assignment.
     */
    public function isArrayName(): bool
    {
        return count($this->segments) === 1 && str_ends_with($this->segments[0]->text, '=');
    }

    private function singleSegmentLiteral(): string|null
    {
        $segment = $this->segments[0];

        if ($segment->type === WordSegmentType::Expansion) {
            return null;
        }

        return $segment->text;
    }

    /**
     * @param  array<array-key, mixed>  $positional
     *
     * @phpstan-assert-if-true !array{} $positional
     */
    private function hasPositionalWords(array $positional): bool
    {
        return $positional !== [];
    }

    private function hasSingleSegment(): bool
    {
        return count($this->segments) === 1;
    }

    private function hasZeroLength(int $bytes): bool
    {
        return $bytes === 0;
    }

    /** @phpstan-assert-if-false !=array{} $this->segments */
    private function hasNoLeadingLiteral(): bool
    {
        return $this->segments === [] || $this->segments[0]->type !== WordSegmentType::Literal;
    }
}

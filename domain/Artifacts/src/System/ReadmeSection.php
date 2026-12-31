<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

/**
 * One titled section of a README: its Markdown and how many rows of a table it holds.
 */
final readonly class ReadmeSection
{
    /**
     * @param  string  $title
     * @param  list<string>  $lines
     * @param  int  $rows
     */
    public function __construct(
        public string $title,
        public array $lines = [],
        public int $rows = 0,
    ) {}

    /**
     * The Markdown of the section, a line break after each line.
     */
    public function text(): string
    {
        return implode(array_map(static fn (string $line): string => $line."\n", $this->lines));
    }

    /**
     * The section with the line added, counted when it is a row of a table.
     */
    public function withLine(string $line, bool $isRow): self
    {
        return new self($this->title, [...$this->lines, $line], $this->rows + (int) $isRow);
    }

    /**
     * The section with the rows of its table counted without the head and the line under it.
     */
    public function withoutHeadRows(): self
    {
        return new self($this->title, $this->lines, max(0, $this->rows - 2));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

/**
 * A ledger whose title and mark may be missing, read as Options once the tool ran, and a label it leaves.
 */
final class Ledger
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        private readonly array $lines,
    ) {}

    public function hasTitle(): bool
    {
        return $this->title() !== '';
    }

    public function heading(): string
    {
        $title = $this->title();

        if ($title === '') {
            return 'Untitled';
        }

        return ucfirst($title);
    }

    public function isFirstBlank(): bool
    {
        return $this->firstLine() === '';
    }

    public function isClosed(): bool
    {
        return self::mark(true) !== '';
    }

    public function summary(): string
    {
        return "Ledger: {$this->label()}";
    }

    /**
     * The mark of a closed ledger.
     */
    public static function mark(bool $isClosed): string
    {
        return $isClosed ? 'x' : '';
    }

    /**
     * The ledger's title: its first line without the mark before it.
     */
    private function title(): string
    {
        $first = $this->lines[0] ?? null;

        if ($first === null) {
            return '';
        }

        return ltrim($first, '# ');
    }

    /**
     * The first line, handed back from the title.
     */
    private function firstLine(): string
    {
        return $this->title();
    }

    /**
     * How many lines the ledger holds, as a label.
     */
    private function label(): string
    {
        return $this->lines === [] ? '' : 'Ledger of '.count($this->lines);
    }
}

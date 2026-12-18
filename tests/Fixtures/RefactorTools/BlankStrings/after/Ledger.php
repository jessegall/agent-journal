<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Options\None;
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
        return $this->title()->isDefined();
    }

    public function heading(): string
    {
        $title = $this->title();

        if ($title->isEmpty()) {
            return 'Untitled';
        }

        return ucfirst($title->get());
    }

    public function isFirstBlank(): bool
    {
        return $this->firstLine()->isEmpty();
    }

    public function isClosed(): bool
    {
        return self::mark(true)->isDefined();
    }

    public function summary(): string
    {
        return "Ledger: {$this->label()}";
    }

    /**
     * The mark of a closed ledger.
     *
     * @return Option<string>
     */
    public static function mark(bool $isClosed): Option
    {
        return $isClosed ? new Some('x') : new None();
    }

    /**
     * The ledger's title: its first line without the mark before it.
     *
     * @return Option<string>
     */
    private function title(): Option
    {
        $first = $this->lines[0] ?? null;

        if ($first === null) {
            return new None();
        }

        return new Some(ltrim($first, '# '));
    }

    /**
     * The first line, handed back from the title.
     *
     * @return Option<string>
     */
    private function firstLine(): Option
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

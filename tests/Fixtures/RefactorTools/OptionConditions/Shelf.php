<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionConditions;

use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A shelf whose labels are Options of sure values filtered by conditions that never read them, an if in disguise; a
 * filter that reads the value, and a value that may be missing, are left.
 */
final class Shelf
{
    public function __construct(
        private bool $isFull,
        private string|null $note,
    ) {}

    /**
     * @return Option<string>
     */
    public function fullLabel(): Option
    {
        return Option::fromValue('full')->filter(fn (): bool => $this->isFull);
    }

    /**
     * @return Option<string>
     */
    public function emptyLabel(): Option
    {
        return new Some('empty')->filterNot(fn (string $label): bool => $this->isFull);
    }

    /**
     * @return Option<string>
     */
    public function shortLabel(): Option
    {
        return Option::fromValue('short')->filter(static fn (string $label): bool => strlen($label) < 6);
    }

    /**
     * @return Option<string>
     */
    public function noteLabel(): Option
    {
        return Option::fromValue($this->note)->filter(fn (): bool => $this->isFull);
    }
}

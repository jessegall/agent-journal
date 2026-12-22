<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommentTexts;

use Deprecated;

/**
 * Keeps cups that
 * were asked for.
 *
 * @template T
 */
final class Cupboard
{
    /** The most cups it can be told to take. */
    private const int LIMIT = 6;

    /**
     * The colour.
     */
    private string $colour = 'white';

    /**
     * @var list<string>
     */
    private array $cups = [];

    #[Deprecated]
    public function add(string $cup): void
    {
        $this->cups[] = $cup;
    }

    // ----------[ Questions ]----------

    /** @return list<string> */
    public function cups(): array
    {
        return $this->cups;
    }

    /**
     * Tells if it is full.
     */
    public function isFull(): bool
    {
        return count($this->cups) === self::LIMIT;
    }

    /**
     * Gives back whether it has the cup.
     *
     * @param  string  $cup  the name
     *                       of the cup
     * @return bool
     */
    public function has(string $cup): bool
    {
        return in_array($cup, $this->cups, true);
    }
}

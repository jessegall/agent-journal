<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommentTexts;

use Deprecated;

/**
 * Keeps the cups of the kitchen, each on the hook it came from, so a cup that was washed goes back to where the cook
 * expects it.
 *
 * @template T
 */
final class Cupboard
{
    /** The most cups that fit. */
    private const int LIMIT = 6;

    private string $colour = 'white';

    /**
     * @var list<string>
     */
    private array $cups = [];

    /**
     * Hangs the cup on the first free hook.
     */
    #[Deprecated]
    public function add(string $cup): void
    {
        $this->cups[] = $cup;
    }

    // ----------[ Questions ]----------

    /**
     * The cups that hang now.
     *
     * @return list<string>
     */
    public function cups(): array
    {
        return $this->cups;
    }

    /**
     * Whether every hook is taken.
     */
    public function isFull(): bool
    {
        return count($this->cups) === self::LIMIT;
    }

    /**
     * @param  string  $cup  the name
     *                       of the cup
     * @return bool
     */
    public function has(string $cup): bool
    {
        return in_array($cup, $this->cups, true);
    }
}

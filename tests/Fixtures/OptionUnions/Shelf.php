<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionUnions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A shelf with a book on it, or none.
 */
final class Shelf
{
    /**
     * The first book.
     */
    public Book|None $first;

    public function __construct(private readonly None|Some $label) {}

    /**
     * The last book.
     *
     * @param  Option<string>  $title
     * @return Book|None
     */
    public function last(Option $title): Book|None
    {
        return $this->first;
    }

    /**
     * The label.
     *
     * @return Option<string>
     */
    public function label(): Option
    {
        return $this->label;
    }

    /**
     * No book.
     */
    public function nothing(): None
    {
        return None::create();
    }
}

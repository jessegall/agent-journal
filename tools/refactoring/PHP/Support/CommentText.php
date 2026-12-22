<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use Tools\Refactoring\PHP\Support\Exceptions\CommentTextRefused;

/**
 * A text written by hand for one doc comment: the file, the place in it, and what the comment must say.
 */
final readonly class CommentText
{
    /**
     * @param  string  $path  the file, relative to the project
     * @param  string  $place  a method as its name with (), or the words the present comment begins with
     * @param  Option<string>  $text  none to take the present text away
     */
    private function __construct(
        public string $path,
        public string $place,
        public Option $text,
    ) {}

    /**
     * Reads a line such as app/Shelf.php|stocked()|The books on the shelf.
     *
     * @throws CommentTextRefused
     */
    public static function fromLine(string $line): self
    {
        $parts = array_map(trim(...), explode('|', $line, 3));

        if (count($parts) !== 3 || in_array('', [$parts[0], $parts[1]], true)) {
            throw CommentTextRefused::unreadable($line);
        }

        [$path, $place, $text] = $parts;

        return new self($path, $place, Option::fromValue($text));
    }

    /**
     * The name of the method the place names; none when it gives the words of a comment.
     *
     * @return Option<string>
     */
    public function method(): Option
    {
        $isMethod = str_ends_with($this->place, '()') && ! str_contains($this->place, ' ');

        return Option::when($isMethod, fn (): string => substr($this->place, 0, -2));
    }
}

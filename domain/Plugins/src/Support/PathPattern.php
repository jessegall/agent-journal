<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * A file pattern of a check, relative to the checkout: a star stands for any part of one name, two stars for any
 * number of folders, a question mark for one character.
 */
final readonly class PathPattern
{
    public function __construct(private string $pattern) {}

    /**
     * Whether the path, relative to the checkout, fits the pattern.
     */
    public function matches(string $path): bool
    {
        return preg_match($this->expression(), $path) === 1;
    }

    /**
     * The regular expression of the pattern.
     */
    private function expression(): string
    {
        $quoted = preg_quote($this->pattern, '#');

        $expression = strtr($quoted, [
            '\*\*/' => '(?:.*/)?',
            '\*\*' => '.*',
            '\*' => '[^/]*',
            '\?' => '[^/]',
        ]);

        return "#^{$expression}$#";
    }
}

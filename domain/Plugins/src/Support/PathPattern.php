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
        $shape = self::shapeOf($this->pattern);

        return preg_match("#^{$shape}$#", $path) === 1;
    }

    /**
     * The pattern as a part of a regular expression with # at its ends.
     */
    public static function shapeOf(string $pattern): string
    {
        return strtr(preg_quote($pattern, '#'), [
            '\*\*/' => '(?:.*/)?',
            '\*\*' => '.*',
            '\*' => '[^/]*',
            '\?' => '[^/]',
        ]);
    }
}

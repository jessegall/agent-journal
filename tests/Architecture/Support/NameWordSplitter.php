<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The words of a name, as the naming rules and the refactoring tools read them.
 */
final class NameWordSplitter
{
    /**
     * The words of a name, split at each capital, underscore and digit run, in lower case.
     *
     * @param  string  $name
     * @return list<string>
     */
    public static function of(string $name): array
    {
        $bare = ltrim((string) preg_replace('/^.*::/', '', $name), '$');

        $spaced = preg_replace([
            '/([a-z0-9])([A-Z])/',
            '/([A-Z]+)([A-Z][a-z])/',
            '/[_()]+/',
        ], [
            '$1 $2',
            '$1 $2',
            ' ',
        ], (string) $bare);

        return array_values(array_filter(explode(' ', strtolower((string) $spaced))));
    }
}

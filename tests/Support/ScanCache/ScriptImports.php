<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * The files a script or a Vue file imports, as they stand in its code.
 */
final readonly class ScriptImports
{
    /**
     * An import or export from a file, and an import inside the code; the second group is what it names.
     */
    public const string PATTERN = '/(?:\bfrom\s+|\bimport\s*\(\s*|\bimport\s+)([\'"])([^\'"\n]+)\1/';

    /**
     * What each import names, once.
     *
     * @param  string  $code
     * @return list<string>
     */
    public static function in(string $code): array
    {
        preg_match_all(self::PATTERN, $code, $found);

        return array_values(array_unique($found[2]));
    }
}

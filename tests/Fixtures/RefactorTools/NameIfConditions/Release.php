<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameIfConditions;

final class Release
{
    private const string INITIAL = '1';

    public function accepts(string|null $version): bool
    {
        if ($version !== null && $version !== self::INITIAL && ! ctype_digit($version)) {
            return false;
        }

        return true;
    }

    public function rejectsMissing(string|null $version): bool
    {
        if ($version === null) {
            return false;
        }

        return true;
    }
}

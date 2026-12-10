<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameIfConditions;

final class Release
{
    public function accepts(string|null $version): bool
    {
        if ($version !== null && ! ctype_digit($version)) {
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

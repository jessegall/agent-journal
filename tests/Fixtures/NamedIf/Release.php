<?php

declare(strict_types=1);

namespace Tests\Fixtures\NamedIf;

final class Release
{
    private const string INITIAL = '1';

    public function accepts(string|null $version, string $previous, bool $isReady): bool
    {
        if (! $isReady) {
            return false;
        }

        if ($version !== null && $version !== self::INITIAL && ! ctype_digit($version)) {
            return false;
        }

        if ($version === null) {
            return false;
        }

        if (str_contains($version, '.')) {
            return false;
        } elseif ($version === $previous) {
            return false;
        }

        if ($version === self::INITIAL) {
            return true;
        }

        return $this->isNew($version);
    }

    private function isNew(string $version): bool
    {
        return $version !== self::INITIAL;
    }
}

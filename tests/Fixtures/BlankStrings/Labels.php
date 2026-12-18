<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings;

/**
 * Labels of a shelf: a prefix that may be missing, and labels joined from their parts.
 */
final class Labels
{
    public function label(string $name): string
    {
        return $this->prefixed($name, 'Top: ');
    }

    private function prefixed(string $name, string $prefix = ''): string
    {
        if ($prefix === '') {
            return $name;
        }

        return $prefix.$name;
    }

    public function joined(array $parts): string
    {
        return implode('', $parts);
    }

    public function plain(string $name): string
    {
        return $this->prefixed($name, '');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HoistArguments;

/**
 * A class with one argument that builds a string inline under a name its parameter gives, one with no good name, and
 * one that works nothing out.
 */
final class Labels
{
    public function hasFingerprint(string $first, string $second): bool
    {
        $haystack = md5($first.'|'.$second);
        return str_contains($haystack, 'x');
    }

    public function shout(string $first, string $second): string
    {
        return strtoupper(md5($first.'|'.$second));
    }

    public function plain(string $text): string
    {
        return strtoupper(trim($text));
    }

    public function spread(string $first, string $second): void
    {
        $this->append(
            $this->labelOf($first),
            $second,
        );
    }

    private function append(string $label, string $second): void {}

    private function labelOf(string $first): string
    {
        return $first;
    }
}

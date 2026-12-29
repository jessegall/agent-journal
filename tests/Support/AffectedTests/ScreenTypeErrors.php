<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The type errors of a screen check, split between the extension's files and the rest.
 */
final readonly class ScreenTypeErrors
{
    private const string ERROR_LINE = '/^(.+?)\(\d+,\d+\): error /';

    private function __construct(public string $ofPackage, public int $elsewhere) {}

    /**
     * Reads the plain output of the compiler, whose paths are relative to the folder it ran in; the indented lines
     * under an error belong to it.
     */
    public static function in(string $output, string $root, string $package): self
    {
        $own = '';
        $elsewhere = 0;
        $isOwn = true;

        foreach (explode("\n", rtrim($output)) as $line) {
            if (preg_match(self::ERROR_LINE, $line, $matches) === 1) {
                $file = str_starts_with($matches[1], '/') ? $matches[1] : "{$root}/{$matches[1]}";
                $isOwn = str_starts_with((string) realpath($file), "{$package}/");
                $elsewhere += $isOwn ? 0 : 1;
            }

            if ($isOwn && $line !== '') {
                $own .= "{$line}\n";
            }
        }

        return new self($own, $elsewhere);
    }
}

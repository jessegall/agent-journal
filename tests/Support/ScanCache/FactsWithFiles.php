<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * The facts of a file that also rest on other files, such as that of a parent class, with the fingerprint each had.
 */
final readonly class FactsWithFiles
{
    /**
     * @param  list<mixed>  $facts
     * @param  array<string, string>  $fingerprints  by the path of each other file from the checkout's folder
     */
    public function __construct(public array $facts, private array $fingerprints) {}

    /**
     * Whether each of the other files is still as it was.
     */
    public function areCurrent(): bool
    {
        return array_all(
            $this->fingerprints,
            static fn (string $fingerprint, string $path): bool => ScanCache::fingerprintAt($path) === $fingerprint,
        );
    }
}

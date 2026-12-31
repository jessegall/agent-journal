<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Fit\Dto;

use App\Engine\Data\JournalDto;

/**
 * An extension to try against this code: its package, its version, its domains and its classes.
 */
final class TriedPackage extends JournalDto
{
    /**
     * @param  string  $package
     * @param  string  $version  what a verdict is kept for, such as the commit
     * @param  list<string>  $domains  the classes of its domains
     * @param  array<string, string>  $folders  the folder of each of its namespaces
     * @param  bool  $isFromComposer  whether Composer holds the package, not the journal
     */
    public function __construct(
        public readonly string $package,
        public readonly string $version,
        public readonly array $domains,
        public readonly array $folders,
        public readonly bool $isFromComposer = false,
    ) {}
}

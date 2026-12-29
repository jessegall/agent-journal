<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;

/**
 * An approved version of an extension with its names and its files.
 */
final class HandedOverExtension extends JournalDto
{
    /**
     * @param  string  $package
     * @param  string  $key
     * @param  string  $domain
     * @param  string  $commit
     * @param  string  $digest
     * @param  array<string, string>  $files  the contents of each file by its path
     */
    public function __construct(
        public readonly string $package,
        public readonly string $key,
        public readonly string $domain,
        public readonly string $commit,
        public readonly string $digest,
        public readonly array $files,
    ) {}
}

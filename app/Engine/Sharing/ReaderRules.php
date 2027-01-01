<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use Illuminate\Filesystem\Filesystem;

/**
 * The number of the writer of shared pages as it is now, apart from the number of the artifact writers.
 */
final readonly class ReaderRules
{
    /**
     * The oldest page a link may still show. Raise it by one only when a repair makes every page made before unsafe.
     */
    public const int OLDEST_SAFE_COPY = 1;

    /**
     * The files that decide what a shared page holds.
     */
    private const array FILES = [
        'app/Engine/Texts/UnseenCharacters.php',
        'app/Http/Support/JournalAddresses.php',
        'app/Http/Support/SafeMarkdown.php',
        'app/Http/Support/ScrollingTableExtension.php',
        'app/Http/Support/SharedPageCheck.php',
        'app/Http/Support/SharedPageWriter.php',
        'app/Http/Support/SharedText.php',
        'resources/shared-page/page.css',
        'resources/shared-page/page.html',
    ];

    public function __construct(private Filesystem $files) {}

    /**
     * The number that changes when a file of the writer does.
     */
    public function number(): string
    {
        return hash('sha256', implode(':', array_map($this->digestOf(...), self::FILES)));
    }

    /**
     * The digest of one file of the writer.
     */
    private function digestOf(string $file): string
    {
        return (string) $this->files->hash(base_path($file), 'sha256');
    }
}

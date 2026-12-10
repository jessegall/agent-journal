<?php

declare(strict_types=1);

namespace Tests\Fixtures\ArchitectureCodeReads;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Support\InlineArgumentScan;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\ScanCache\ScanCache;

/**
 * An architecture test that reads the code only through ScanCache: it lists files and reads and tokenizes one, and
 * parses snippets it writes itself.
 */
final class CachedReadingTest
{
    public function test_reads_the_code_through_the_cache(): void
    {
        $folders = ['app', ...glob('domain/*/src') ?: []];
        $findings = ScanCache::findingsInFolders(new InlineArgumentScan(), $folders);
        $composer = file_get_contents('composer.json');
        $tokens = token_get_all((string) $composer);
        $views = Finder::create()->in('resources/views')->name('*.php');

        foreach (['first', 'second'] as $written) {
            $parsed = ParsedFile::fromCode('snippet.php', "<?php echo '{$written}';");
        }
    }
}

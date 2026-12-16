<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\DomainFileReader;

/**
 * What the checks that read core as text share: the files of core that are read, and the words that name a domain
 * on a line. CoreNamesDomainValidator judges with it, and CoreNamesNoDomainTest lists the files.
 */
final class CoreDomainText
{
    /**
     * The folders written by generators, which name whatever they are given.
     */
    private const string GENERATED_FOLDERS = '#^(bootstrap/cache|resources/js/(generated|routes|actions|wayfinder))/#';

    /**
     * The generated type manifest.
     */
    private const string GENERATED_TYPE_MANIFEST = 'resources/js/typescript-transformer-manifest.json';

    /**
     * The files that install the domains, which may name them.
     */
    private const array COMPOSITION = [
        'config/journal.php',
        'bootstrap/providers.php',
        'bootstrap/app.php',
        'config/auth.php',
        'database/seeders/DatabaseSeeder.php',
    ];

    /**
     * The folders of core read as text.
     */
    private const array CORE_FOLDERS = [
        'app',
        'config',
        'routes',
        'database',
        'bootstrap',
        'resources/js',
        'tests/Support',
    ];

    /**
     * Every core file read as text: code, config, routes, database, bootstrap, the core frontend and the core test
     * support with its test journal, less the files that compose the domains and what is generated.
     *
     * @param  string  $root
     * @return list<string> absolute paths
     */
    public static function coreFiles(string $root): array
    {
        $files = [];

        foreach (self::CORE_FOLDERS as $folder) {
            if (! is_dir("{$root}/{$folder}")) {
                continue;
            }

            foreach (DomainFileReader::filesUnder("{$root}/{$folder}") as $entry) {
                $relative = substr($entry->getPathname(), strlen($root) + 1);

                if (self::isRead($relative)) {
                    $files[] = $entry->getPathname();
                }
            }
        }

        sort($files);

        return $files;
    }

    /**
     * The domain a line names, or null when it names none.
     *
     * @param  string  $line
     * @param  list<string>  $domains
     * @return string|null
     */
    public static function mentionedDomain(string $line, array $domains): string|null
    {
        $hasDomainPath = str_contains($line, 'Domain\\') || str_contains($line, 'domain/');

        if (! $hasDomainPath) {
            return null;
        }

        foreach ($domains as $domain) {
            $lower = strtolower($domain);

            if (preg_match('#Domain\\\\+'.$domain.'\b|domain/'.$domain.'\b|@domain/'.$lower.'\b#', $line) === 1) {
                return $domain;
            }
        }

        return null;
    }

    /**
     * @param  string  $relative
     * @return bool
     */
    private static function isRead(string $relative): bool
    {
        $isGenerated = $relative === self::GENERATED_TYPE_MANIFEST || preg_match(self::GENERATED_FOLDERS, $relative) === 1;
        $isComposition = in_array($relative, self::COMPOSITION, true);

        return ! $isGenerated && ! $isComposition && preg_match('/\.(php|ts|vue|js|json|md)$/', $relative) === 1;
    }
}

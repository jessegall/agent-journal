<?php

declare(strict_types=1);
use PhpParser\Node;
use Tests\Support\ScanCache\DomainFileReader;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

/**
 * Lists every mention of a domain in core's files, read as text: a Domain\<Name> namespace, a domain/<Name> path or a
 *
 * @domain/<name> frontend import, in code, strings, comments and docblocks alike. Core never depends on a domain, and
 * the class scan of DomainBoundaryTest cannot see a name in a string, a config file or a comment.
 * Only the composition files that install the domains and generated caches may name them.
 *
 *   php tools/refactoring/core-domain-text.php [<root>]
 *       prints "file:line<TAB>..." for each mention, and fails while there is one.
 */

/** The folders written by generators, which name whatever they are given. */
const GENERATED_FOLDERS = '#^(bootstrap/cache|resources/js/(generated|routes|actions|wayfinder))/#';

const GENERATED_TYPE_MANIFEST = 'resources/js/typescript-transformer-manifest.json';

/**
 * The lines of one core file that name a domain, as "line<TAB>fault".
 *
 * @param  list<Node>  $tree
 * @param  array{domains: list<string>}  $context  the installed domains
 * @return list<string>
 */
function coreDomainFaultsIn(string $file, string $code, array $tree, array $context): array
{
    $faults = [];

    foreach (explode("\n", $code) as $index => $line) {
        $named = mentionedDomain($line, $context['domains']);

        if ($named !== null) {
            $faults[] = ($index + 1)."\tcore names the {$named} domain: reach it only through what it exports, and name "
                .'it only in the composition files';
        }
    }

    return $faults;
}

function runCoreDomainText(string $root): void
{
    $context = ['domains' => installedDomains($root)];
    $faults = [];

    foreach (coreFiles($root) as $file) {
        $relative = substr($file, strlen($root) + 1);

        foreach (coreDomainFaultsIn($file, (string) file_get_contents($file), [], $context) as $fault) {
            $faults[] = "{$relative}:{$fault}";
        }
    }

    echo implode('', array_map(fn (string $fault) => $fault."\n", $faults));
    exit($faults === [] ? 0 : 1);
}

/**
 * The names of the domains under domain/.
 *
 * @return list<string>
 */
function installedDomains(string $root): array
{
    return array_map(basename(...), DomainFileReader::foldersMatching("{$root}/domain/*"));
}

/**
 * Every core file read as text: code, config, routes, database, bootstrap, the core frontend and the core test support
 * with its test journal, less the files that compose the domains and what is generated.
 *
 * @return list<string>
 */
function coreFiles(string $root): array
{
    $composition = [
        'bootstrap/domains.php',
        'bootstrap/providers.php',
        'bootstrap/app.php',
        'config/auth.php',
        'database/seeders/DatabaseSeeder.php',
    ];
    $files = [];

    foreach ([
        'app',
        'config',
        'routes',
        'database',
        'bootstrap',
        'resources/js',
        'tests/Support',
    ] as $folder) {
        if (! is_dir("{$root}/{$folder}")) {
            continue;
        }

        $entries = DomainFileReader::filesUnder("{$root}/{$folder}");

        foreach ($entries as $entry) {
            $relative = substr($entry->getPathname(), strlen($root) + 1);

            if ($relative === GENERATED_TYPE_MANIFEST || preg_match(GENERATED_FOLDERS, $relative) === 1
                || in_array($relative, $composition, true)
                || preg_match('/\.(php|ts|vue|js|json|md)$/', $relative) !== 1) {
                continue;
            }

            $files[] = $entry->getPathname();
        }
    }

    sort($files);

    return $files;
}

/**
 * The domain a line names, or null when it names none.
 *
 * @param  list<string>  $domains
 */
function mentionedDomain(string $line, array $domains): string|null
{
    $hasChatWord = namesChatWord($line);
    $hasDomainPath = str_contains($line, 'Domain\\') || str_contains($line, 'domain/');

    if (! $hasChatWord && ! $hasDomainPath) {
        return null;
    }

    foreach ($domains as $domain) {
        $lower = strtolower($domain);

        if ($domain === 'Chat' && $hasChatWord) {
            return $domain;
        }

        if ($hasDomainPath && preg_match('#Domain\\\\+'.$domain.'\b|domain/'.$domain.'\b|@domain/'.$lower.'\b#', $line) === 1) {
            return $domain;
        }
    }

    return null;
}

function namesChatWord(string $text): bool
{
    return preg_match('/chat(?!gpt)|conversation/i', $text) === 1;
}

/**
 * @param  list<Node>  $tree
 * @return list<string>
 */
function coreChatFaultsIn(string $file, string $code, array $tree): array
{
    $faults = [];

    if (namesChatWord($file)) {
        $faults[] = "1\tcore file names Chat";
    }

    foreach (explode("\n", $code) as $index => $line) {
        if (namesChatWord($line)) {
            $faults[] = ($index + 1)."\t".trim($line);
        }
    }

    return $faults;
}

// Run as a command, not when another tool loads these functions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    runCoreDomainText($argv[1] ?? dirname(__DIR__, 2));
}

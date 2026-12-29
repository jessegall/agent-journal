<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Where a file of an extension stands: the folder of its package and the domain whose folder holds it.
 */
final readonly class ExtensionPlace
{
    /**
     * The namespace root of the journal's own domains, a name no extension may take.
     */
    private const string JOURNAL_ROOT = 'Domain';

    private function __construct(
        public string $root,
        public string $name,
        public string $domainFolder,
        public string $inside,
    ) {}

    /**
     * The place of the file inside an extension of several domains; none for any other file.
     *
     * @return Option<self>
     */
    public static function of(string $path): Option
    {
        $steps = explode('/', $path);
        $at = array_search('domain', array_reverse($steps, true), true);
        $domainAt = is_int($at) ? $at : count($steps);
        $srcAt = array_search('src', $steps, true);
        $rootLength = is_int($at) ? $domainAt : (int) $srcAt;
        $root = implode('/', array_slice($steps, 0, $rootLength));

        $name = self::nameAt($root);

        if ($rootLength === 0 || $name === '') {
            return new None();
        }

        $folder = is_int($at) ? $steps[$at + 1] : '';

        return new Some(new self($root, $name, $folder, implode('/', array_slice($steps, $rootLength))));
    }

    /**
     * The name of the extension of several domains in the folder, in studly case, as its composer.json declares its
     * namespace; empty for any other folder, the journal's own included.
     */
    private static function nameAt(string $root): string
    {
        $composer = json_decode(ParsedFile::textOf("{$root}/composer.json"), true);
        $folders = $composer['autoload']['psr-4'] ?? [];
        $namespaces = array_keys(array_filter($folders, static fn (string $folder): bool => str_starts_with($folder, 'domain/')));

        $root = $namespaces === [] ? '' : explode('\\', $namespaces[0])[0];

        return $root === self::JOURNAL_ROOT ? '' : $root;
    }
}

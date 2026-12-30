<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\ExtensionRoot;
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
        public ExtensionRoot $namespace,
    ) {}

    /**
     * The place of the file inside an extension of several domains; none for any other file.
     *
     * @param  string  $path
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

        $declared = self::namespaceAt($root);

        if ($rootLength === 0 || $declared->isEmpty()) {
            return new None();
        }

        $namespace = $declared->get();

        $folder = is_int($at) ? $steps[$at + 1] : '';

        $inside = implode('/', array_slice($steps, $rootLength));

        return new Some(new self($root, $namespace->name, $folder, $inside, $namespace));
    }

    /**
     * The namespace of the extension of several domains in the folder, as its composer.json declares it for the folder
     * of a domain; none for any other folder, the journal's own included.
     *
     * @param  string  $folder
     * @return Option<ExtensionRoot>
     */
    private static function namespaceAt(string $folder): Option
    {
        $composer = json_decode(ParsedFile::textOf("{$folder}/composer.json"), true);
        $folders = $composer['autoload']['psr-4'] ?? [];
        $namespace = array_key_first(array_filter($folders, static fn (string $path): bool => str_starts_with($path, 'domain/')));

        return Option::fromValue($namespace)
            ->map(static fn (string $found): ExtensionRoot => ExtensionRoot::of(implode('\\', array_slice(explode('\\', rtrim($found, '\\')), 0, -1))))
            ->filter(static fn (ExtensionRoot $root): bool => $root->name !== '' && ! str_starts_with($root->namespace, self::JOURNAL_ROOT.'\\'));
    }
}

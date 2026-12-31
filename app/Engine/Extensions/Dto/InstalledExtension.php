<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ExtensionRoot;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * An extension this version of the journal holds: its package, the classes of its domains, the version and commit it was
 * built from, and why the build passed it over when it did.
 */
final class InstalledExtension extends JournalDto
{
    /**
     * A package name, which is also the path of its folder.
     */
    private const string PACKAGE_PATTERN = '~^[a-z0-9]([a-z0-9_.-]*[a-z0-9])?/[a-z0-9]([a-z0-9_.-]*[a-z0-9])?$~D';

    /**
     * The class of a domain: that of an extension of one, or of one with several.
     */
    private const string DOMAIN_PATTERN = '~^(Domain\\\\[A-Za-z0-9_]+|(?!Domain\\\\)(?:[A-Za-z0-9_]+\\\\){1,2}[A-Za-z0-9_]+)\\\\[A-Za-z0-9_]+Domain$~D';

    /**
     * @param  string  $package
     * @param  non-empty-list<string>  $domains
     * @param  string  $version
     * @param  string  $commit
     * @param  Option<string>  $leftOut  none for one the build took
     */
    public function __construct(
        public readonly string $package,
        public readonly array $domains,
        public readonly string $version,
        public readonly string $commit,
        public readonly Option $leftOut = new None(),
    ) {}

    /**
     * The extension of an entry of the file; none for one whose package or classes are not written as ones. An entry
     * an earlier journal wrote names its one domain alone.
     *
     * @param  array<array-key, mixed>  $entry
     * @return Option<self>
     */
    public static function of(array $entry): Option
    {
        $texts = array_filter($entry, is_string(...));
        $one = (array) ($texts['domain'] ?? []);
        $domains = $entry['domains'] ?? $one;

        if (! isset($texts['package'], $texts['version'], $texts['commit']) || ! is_array($domains) || $domains === []) {
            return new None();
        }

        $isWritten = preg_match(self::PACKAGE_PATTERN, $texts['package']) === 1
            && array_all($domains, self::isDomainName(...));

        if (! $isWritten) {
            return new None();
        }

        $leftOut = Option::fromValue($texts['leftOut'] ?? null)->filter(filled(...));

        return new Some(new self(
            $texts['package'],
            array_values($domains),
            $texts['version'],
            $texts['commit'],
            $leftOut,
        ));
    }

    /**
     * The same extension, left out of the journal for the reason.
     */
    public function leftOutFor(string $reason): self
    {
        return new self($this->package, $this->domains, $this->version, $this->commit, new Some($reason));
    }

    /**
     * Whether the domain is one of its own.
     */
    public function holds(string $domain): bool
    {
        return in_array($domain, $this->domains, true);
    }

    /**
     * The folder of the classes of each of its domains, by their namespace.
     *
     * @return array<string, string>
     */
    public function domainFolders(): array
    {
        $folders = [];

        foreach ($this->domains as $domain) {
            $namespace = Str::beforeLast($domain, '\\').'\\';
            $source = 'src';

            if (DomainFolder::isListedOfExtension($domain)) {
                $source = 'domain/'.ExtensionRoot::ofDomainClass($domain)->domainOf($domain).'/src';
            }

            $folders[$namespace] = base_path("vendor/{$this->package}/{$source}");
        }

        return $folders;
    }

    /**
     * The class that lists the domains of one with several; none for one of one domain.
     *
     * @return Option<string>
     */
    public function extensionClass(): Option
    {
        return Option::fromValue(array_find($this->domains, DomainFolder::isListedOfExtension(...)))
            ->map(static fn (string $domain): string => ExtensionRoot::ofDomainClass($domain)->extensionClass());
    }

    /**
     * The folder of the class that lists the domains of one with several, by its namespace; none for one of one domain.
     *
     * @return array<string, string>
     */
    public function extensionFolders(): array
    {
        $domain = array_find($this->domains, DomainFolder::isListedOfExtension(...));

        if ($domain === null) {
            return [];
        }

        $namespace = ExtensionRoot::ofDomainClass($domain)->namespace;

        return [$namespace => base_path("vendor/{$this->package}/src")];
    }

    /**
     * The classes of its domains that cannot be loaded.
     *
     * @return list<string>
     */
    public function missingDomains(): array
    {
        return array_values(array_filter($this->domains, static fn (string $domain): bool => ! class_exists($domain)));
    }

    /**
     * Whether these are exactly the domains it was installed with.
     *
     * @param  list<string>  $domains
     * @return bool
     */
    public function hasDomains(array $domains): bool
    {
        return $domains === $this->domains;
    }

    /**
     * Whether the value is written as the class of a domain.
     */
    private static function isDomainName(mixed $domain): bool
    {
        return is_string($domain) && preg_match(self::DOMAIN_PATTERN, $domain) === 1;
    }
}

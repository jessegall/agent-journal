<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * An extension this version of the journal holds: its package, the class of its domain, the version and commit it was
 * built from, and why the build passed it over when it did.
 */
final class InstalledExtension extends JournalDto
{
    /**
     * A package name, which is also the path of its folder.
     */
    private const string PACKAGE_PATTERN = '~^[a-z0-9]([a-z0-9_.-]*[a-z0-9])?/[a-z0-9]([a-z0-9_.-]*[a-z0-9])?$~D';

    /**
     * The class of a domain.
     */
    private const string DOMAIN_PATTERN = '~^Domain\\\\[A-Za-z0-9_]+\\\\[A-Za-z0-9_]+Domain$~D';

    /**
     * @param  string  $package
     * @param  string  $domain
     * @param  string  $version
     * @param  string  $commit
     * @param  Option<string>  $leftOut  none for one the build took
     */
    public function __construct(
        public readonly string $package,
        public readonly string $domain,
        public readonly string $version,
        public readonly string $commit,
        public readonly Option $leftOut = new None(),
    ) {}

    /**
     * The extension of an entry of the file; none for one whose package or class is not written as one.
     *
     * @param  array<array-key, mixed>  $entry
     * @return Option<self>
     */
    public static function of(array $entry): Option
    {
        $texts = array_filter($entry, is_string(...));

        if (! isset($texts['package'], $texts['domain'], $texts['version'], $texts['commit'])) {
            return new None();
        }

        $isWritten = preg_match(self::PACKAGE_PATTERN, $texts['package']) === 1
            && preg_match(self::DOMAIN_PATTERN, $texts['domain']) === 1;

        if (! $isWritten) {
            return new None();
        }

        $leftOut = Option::fromValue($texts['leftOut'] ?? null)->filter(filled(...));

        return new Some(new self($texts['package'], $texts['domain'], $texts['version'], $texts['commit'], $leftOut));
    }

    /**
     * The namespace of its classes.
     */
    public function namespace(): string
    {
        return Str::beforeLast($this->domain, '\\').'\\';
    }

    /**
     * The folder of its classes, in the packages of the journal.
     */
    public function sourceFolder(): string
    {
        return base_path("vendor/{$this->package}/src");
    }
}

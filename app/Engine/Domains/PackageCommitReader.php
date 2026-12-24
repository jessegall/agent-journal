<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads for which commit of the journal the package of a domain was made, as its composer.json says.
 */
final readonly class PackageCommitReader
{
    /**
     * Where the commit stands in composer.json.
     */
    private const string PLACE = 'extra.journal.commit';

    public function __construct(private Filesystem $files) {}

    /**
     * The commit; none for a domain of the journal itself and for a package that names none.
     *
     * @return Option<string>
     */
    public function commitOf(Domain $domain): Option
    {
        return Option::fromValue(DomainFolder::pathOf($domain).'/composer.json')
            ->filter(static fn (): bool => DomainFolder::isPackage($domain))
            ->filter($this->files->exists(...))
            ->map($this->files->json(...))
            ->flatMap(static fn (array $package): Option => Option::fromValue(data_get($package, self::PLACE)))
            ->filter(is_string(...));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DomainSwitchData;

/**
 * Reads the switch of an extension.
 */
final readonly class ExtensionSwitchReader
{
    public function __construct(
        private DomainRegistry $domains,
        private DomainSwitchReader $switches,
    ) {}

    /**
     * The switch of an installed extension; none for one the journal does not run, such as one switched off from outside.
     *
     * @param  Extension  $extension
     * @param  Option<InstalledExtension>  $installed  its entry in what the journal holds
     * @return Option<DomainSwitchData>
     */
    public function of(Extension $extension, Option $installed = new None()): Option
    {
        $classes = $installed->map(static fn (InstalledExtension $entry): array => $entry->domains)->getOrElse([]);
        $domains = $this->domains->domainsOf($classes);

        if ($domains === []) {
            return new None();
        }

        return new Some($this->switches->ofExtension($extension, $domains));
    }
}

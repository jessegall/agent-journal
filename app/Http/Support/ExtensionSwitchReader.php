<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use App\Http\Data\DomainSwitchData;

/**
 * Reads the switch of an extension.
 */
final readonly class ExtensionSwitchReader
{
    public function __construct(
        private ExtensionList $list,
        private DomainRegistry $domains,
        private DomainSwitchReader $switches,
    ) {}

    /**
     * The switch of an installed extension; none for one the journal does not run, such as one switched off from outside.
     *
     * @param  Extension  $extension
     * @return Option<DomainSwitchData>
     */
    public function of(Extension $extension): Option
    {
        $running = array_find(
            $this->list->installed(),
            static fn (InstalledExtension $entry): bool => $entry->package === $extension->package,
        );

        $domain = array_find(
            $this->domains->listed(),
            static fn (Domain $listed): bool => $listed::class === $running?->domain,
        );

        return Option::fromValue($domain)->map($this->switches->of(...));
    }
}

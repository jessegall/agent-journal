<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainFolder;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;

/**
 * Reads the installed extensions of several domains, which the settings show as one each.
 */
final readonly class BundledExtensionReader
{
    public function __construct(private ExtensionList $list) {}

    /**
     * Each of them in the order of their titles; asks the database nothing when none is installed.
     *
     * @return list<Extension>
     */
    public function all(): array
    {
        $bundles = array_filter($this->list->installed(), static fn (InstalledExtension $entry): bool => array_any(
            $entry->domains,
            DomainFolder::isOfExtension(...),
        ));

        $packages = array_values(array_map(
            static fn (InstalledExtension $entry): string => $entry->package,
            $bundles,
        ));

        if ($packages === []) {
            return [];
        }

        return Extension::query()->forPackages($packages)->get()
            ->sortBy(static fn (Extension $extension): string => $extension->title->getOrElse($extension->package))
            ->values()
            ->all();
    }
}

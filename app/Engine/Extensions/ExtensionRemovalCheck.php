<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Exceptions\ExtensionRemovalRefused;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Exceptions\UpdateRefused;
use Carbon\CarbonImmutable;

/**
 * Says whether an extension may be uninstalled or its data deleted. An agent at work never stands in the way.
 */
final readonly class ExtensionRemovalCheck
{
    public function __construct(
        private ExtensionList $list,
        private ExtensionInstallSupport $support,
        private UpdateFolder $folder,
    ) {}

    /**
     * Refuses unless it is installed, nothing else needs it and the updater is free.
     */
    public function assertMayUninstall(Extension $extension): void
    {
        $this->assertUpdaterFree();

        $installed = $this->installedOf($extension)->getOrThrow(ExtensionRemovalRefused::notInstalled());

        foreach ($this->needersOf($installed) as $title) {
            throw ExtensionRemovalRefused::neededBy($title);
        }
    }

    /**
     * Refuses unless data is kept and the updater is free.
     */
    public function assertMayDelete(Extension $extension): void
    {
        $this->assertUpdaterFree();
        $this->assertNotInstalled($extension);

        if (! $extension->hasKeptData()) {
            throw ExtensionRemovalRefused::nothingKept();
        }
    }

    /**
     * Refuses an extension the journal still holds.
     */
    public function assertNotInstalled(Extension $extension): void
    {
        if ($this->installedOf($extension)->isDefined()) {
            throw ExtensionRemovalRefused::stillInstalled();
        }
    }

    /**
     * @return void
     */
    private function assertUpdaterFree(): void
    {
        foreach ($this->support->unsupportedReason() as $reason) {
            throw ExtensionRemovalRefused::unsupported($reason);
        }

        if ($this->folder->status()->isUpdating(CarbonImmutable::now())) {
            throw UpdateRefused::alreadyRunning();
        }
    }

    /**
     * @param  Extension  $extension
     * @return Option<InstalledExtension>
     */
    private function installedOf(Extension $extension): Option
    {
        return Option::fromValue(array_find(
            $this->list->installed(),
            static fn (InstalledExtension $entry): bool => $entry->package === $extension->package,
        ));
    }

    /**
     * The names of the installed extensions that require the domain of this one.
     *
     * @param  InstalledExtension  $needed
     * @return list<string>
     */
    private function needersOf(InstalledExtension $needed): array
    {
        $packages = array_map(
            static fn (InstalledExtension $entry): string => $entry->package,
            $this->list->installed(),
        );

        $others = Extension::query()->forPackages($packages)->get();
        $titles = [];

        foreach ($others as $other) {
            foreach ($other->installedFacts() as $facts) {
                if (in_array($needed->domain, $facts->requiredDomains, true)) {
                    $titles[] = $other->title->getOrElse($other->package);
                }
            }
        }

        return $titles;
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Enums\ExtensionStatus;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Enums\ExtensionChange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Works out where each extension stands; no column keeps it.
 */
final readonly class ExtensionStatusReader
{
    public function __construct(
        private UpdateFolder $folder,
        private ExtensionList $list,
        private SwitchedOffDomainReader $switches,
    ) {}

    /**
     * The status of each extension by its id, with the same number of questions however many there are.
     *
     * @param  iterable<Extension>  $extensions
     * @return array<string, ExtensionStatus>
     */
    public function statusesOf(iterable $extensions): array
    {
        $installed = [];

        foreach ($this->list->installed() as $entry) {
            $installed[$entry->package] = $entry;
        }

        $off = $installed === [] ? [] : $this->switches->classes();
        $run = $this->folder->status()->extension;
        $running = $this->runningExtensionId($run);
        $removing = $this->removedExtensionId($run);
        $failed = $this->failedExtensionId($installed, $run);
        $statuses = [];

        foreach ($extensions as $extension) {
            $entry = Option::fromArraysValue($installed, $extension->package);

            $statuses[$extension->id] = match (true) {
                $removing->select($extension->id)->isDefined() => ExtensionStatus::Uninstalling,
                $running->select($extension->id)->isDefined() => ExtensionStatus::Installing,
                $failed->select($extension->id)->isDefined() => ExtensionStatus::CouldntInstall,
                $entry->isDefined() => $this->installedStatusOf($entry->get(), $off),
                $extension->hasKeptData() => ExtensionStatus::KeptData,
                default => ExtensionStatus::NotInstalled,
            };
        }

        return $statuses;
    }

    /**
     * The status of one that the journal holds.
     *
     * @param  InstalledExtension  $installed
     * @param  list<string>  $switchedOff  the classes of the domains switched off
     * @return ExtensionStatus
     */
    private function installedStatusOf(InstalledExtension $installed, array $switchedOff): ExtensionStatus
    {
        return match (true) {
            $installed->leftOut->isDefined() => ExtensionStatus::LeftOut,
            $this->list->isSwitchedOff($installed->package) => ExtensionStatus::SwitchedOffFromOutside,
            in_array($installed->domain, $switchedOff, true) => ExtensionStatus::Off,
            default => ExtensionStatus::On,
        };
    }

    /**
     * The extension an install works on now: requested and not taken yet, or running.
     *
     * @param  Option<ExtensionRun>  $run
     * @return Option<string>
     */
    private function runningExtensionId(Option $run = new None()): Option
    {
        $status = $this->folder->status();
        $isRunning = $status->isUpdating(CarbonImmutable::now());

        $working = $run->filter(static fn (ExtensionRun $found): bool => $isRunning && ! $found->hasFailed())
            ->filter(static fn (ExtensionRun $found): bool => $found->change->is(ExtensionChange::Install))
            ->map(static fn (ExtensionRun $found): string => $found->id);

        return $this->folder->requestedExtensionVersion()->orElse($working)->flatMap($this->extensionIdOf(...));
    }

    /**
     * The extension that is being taken away now: requested and not taken yet, or running.
     *
     * @param  Option<ExtensionRun>  $run
     * @return Option<string>
     */
    private function removedExtensionId(Option $run = new None()): Option
    {
        $isRunning = $this->folder->status()->isUpdating(CarbonImmutable::now());

        $working = $run->filter(static fn (ExtensionRun $found): bool => $isRunning && ! $found->hasFailed())
            ->filter(static fn (ExtensionRun $found): bool => ! $found->change->is(ExtensionChange::Install))
            ->map(static fn (ExtensionRun $found): string => $found->id);

        return $this->folder->requestedExtensionRemoval()->orElse($working);
    }

    /**
     * The extension whose install failed last and is not installed with that version; none for one the user stopped and all is back of.
     *
     * @param  array<string, InstalledExtension>  $installed
     * @param  Option<ExtensionRun>  $run
     * @return Option<string>
     */
    private function failedExtensionId(array $installed, Option $run = new None()): Option
    {
        $versions = array_map(static fn (InstalledExtension $entry): string => Str::lower($entry->version), $installed);

        return $run
            ->filter(static fn (ExtensionRun $found): bool => $found->hasFailed() && ! $found->wasStoppedWithAllBack())
            ->filter(static fn (ExtensionRun $found): bool => $found->change->is(ExtensionChange::Install))
            ->filter(static fn (ExtensionRun $found): bool => ! in_array($found->id, $versions, true))
            ->map(static fn (ExtensionRun $found): string => $found->id)
            ->flatMap($this->extensionIdOf(...));
    }

    /**
     * The extension of the version; none for a version that is gone.
     *
     * @param  string  $versionId
     * @return Option<string>
     */
    private function extensionIdOf(string $versionId): Option
    {
        $extensionId = ExtensionVersion::query()->whereKey($versionId)->value('extension_id');

        if (is_string($extensionId)) {
            return Option::fromValue($extensionId);
        }

        return new None();
    }
}

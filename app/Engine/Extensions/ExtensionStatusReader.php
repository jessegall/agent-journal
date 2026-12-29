<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Extensions\Dto\ExtensionStanding;
use App\Engine\Extensions\Dto\ExtensionsNow;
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
     * What the journal holds and the updater does now.
     */
    public function now(): ExtensionsNow
    {
        $installed = [];

        foreach ($this->list->installed() as $entry) {
            $installed[$entry->package] = $entry;
        }

        return new ExtensionsNow(
            $installed,
            $this->folder->status(),
            $this->folder->requestedExtensionVersion(),
            $this->folder->requestedExtensionRemoval(),
        );
    }

    /**
     * Where each extension stands by its id, with the same number of questions however many there are.
     *
     * @param  iterable<Extension>  $extensions
     * @param  ExtensionsNow  $now
     * @return array<string, ExtensionStanding>
     */
    public function standingsOf(iterable $extensions, ExtensionsNow $now): array
    {
        $off = $now->installed === [] ? [] : $this->switches->classes();
        $runningVersionId = $this->runningVersionId($now);
        $removing = $this->removedExtensionId($now);
        $failedVersionId = $this->failedVersionId($now->installed, $now);
        $runningExtension = $runningVersionId->flatMap($this->extensionIdOf(...));
        $failedExtension = $failedVersionId->flatMap($this->extensionIdOf(...));
        $standings = [];

        foreach ($extensions as $extension) {
            $entry = $now->entryOf($extension->package);

            $standings[$extension->id] = match (true) {
                $removing->select($extension->id)->isDefined() => new ExtensionStanding(ExtensionStatus::Uninstalling),
                $runningExtension->select($extension->id)->isDefined() => new ExtensionStanding(
                    ExtensionStatus::Installing,
                    $runningVersionId,
                ),
                $failedExtension->select($extension->id)->isDefined() => new ExtensionStanding(
                    ExtensionStatus::CouldntInstall,
                    $failedVersionId,
                ),
                $entry->isDefined() => new ExtensionStanding($this->installedStatusOf($entry->get(), $off)),
                $extension->hasKeptData() => new ExtensionStanding(ExtensionStatus::KeptData),
                default => new ExtensionStanding(ExtensionStatus::NotInstalled),
            };
        }

        return $standings;
    }

    /**
     * The extensions an install or removal is under way or failed for, installed or not.
     *
     * @param  ExtensionsNow  $now
     * @return list<string>
     */
    public function changingExtensionIds(ExtensionsNow $now): array
    {
        $version = $this->runningVersionId($now)->orElse($this->failedVersionId([], $now));

        return [...$version->flatMap($this->extensionIdOf(...)), ...$this->removedExtensionId($now)];
    }

    /**
     * The extension whose removal failed last; none for one the user stopped and all is back of, or one asked again.
     *
     * @param  ExtensionsNow  $now
     * @return Option<string>
     */
    public function failedRemovalId(ExtensionsNow $now): Option
    {
        return $now->status->extension
            ->filter(static fn (ExtensionRun $found): bool => $found->hasFailed() && ! $found->wasStoppedWithAllBack())
            ->filter(static fn (ExtensionRun $found): bool => ! $found->change->is(ExtensionChange::Install))
            ->map(static fn (ExtensionRun $found): string => $found->id)
            ->filter(static fn (string $id): bool => $now->requestedRemovalId->select($id)->isEmpty());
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
            array_any($switchedOff, $installed->holds(...)) => ExtensionStatus::Off,
            default => ExtensionStatus::On,
        };
    }

    /**
     * The version an install works on now: requested and not taken yet, or running.
     *
     * @param  ExtensionsNow  $now
     * @return Option<string>
     */
    private function runningVersionId(ExtensionsNow $now): Option
    {
        return $now->requestedVersionId->orElse($this->workingRunId($now, ExtensionChange::Install));
    }

    /**
     * The extension that is being taken away now: requested and not taken yet, or running.
     *
     * @param  ExtensionsNow  $now
     * @return Option<string>
     */
    private function removedExtensionId(ExtensionsNow $now): Option
    {
        return $now->requestedRemovalId->orElse($this->workingRunId(
            $now,
            ExtensionChange::UninstallKeep,
            ExtensionChange::UninstallDelete,
        ));
    }

    /**
     * What a run of one of these changes that is under way names.
     *
     * @param  ExtensionsNow  $now
     * @param  ExtensionChange  ...$changes
     * @return Option<string>
     */
    private function workingRunId(ExtensionsNow $now, ExtensionChange ...$changes): Option
    {
        $isRunning = $now->status->isUpdating(CarbonImmutable::now());

        return $now->status->extension
            ->filter(static fn (ExtensionRun $found): bool => $isRunning && ! $found->hasFailed())
            ->filter(static fn (ExtensionRun $found): bool => in_array($found->change, $changes, true))
            ->map(static fn (ExtensionRun $found): string => $found->id);
    }

    /**
     * The version whose install failed last and is not installed; none for one the user stopped and all is back of.
     *
     * @param  array<string, InstalledExtension>  $installed
     * @param  ExtensionsNow  $now
     * @return Option<string>
     */
    private function failedVersionId(array $installed, ExtensionsNow $now): Option
    {
        $versions = array_map(static fn (InstalledExtension $entry): string => Str::lower($entry->version), $installed);

        return $now->status->extension
            ->filter(static fn (ExtensionRun $found): bool => $found->hasFailed() && ! $found->wasStoppedWithAllBack())
            ->filter(static fn (ExtensionRun $found): bool => $found->change->is(ExtensionChange::Install))
            ->filter(static fn (ExtensionRun $found): bool => ! in_array($found->id, $versions, true))
            ->map(static fn (ExtensionRun $found): string => $found->id);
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

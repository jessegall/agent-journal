<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Dto\ExtensionsNow;
use App\Engine\Extensions\Dto\ExtensionStanding;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Enums\ExtensionStatus;
use App\Engine\Extensions\ExtensionDataReader;
use App\Engine\Extensions\ExtensionStatusReader;
use App\Engine\Extensions\Fit\Dto\LeftOutPackage;
use App\Engine\Extensions\Fit\FitFile;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\ExtensionActionsData;
use App\Http\Data\ExtensionListData;
use App\Http\Data\ExtensionRowData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\ExtensionMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\DomainSettingsAddress;
use App\Http\Support\ExtensionActionsReader;
use App\Http\Support\ExtensionFrames;
use App\Http\Support\ExtensionSwitchReader;
use App\Http\Support\ExtensionUpdateReader;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * Every installed extension and every one whose data is kept.
 *
 * @implements PageResolver<ExtensionListData>
 */
final readonly class ExtensionListDataResolver implements PageResolver
{
    /**
     * The most extensions the list holds.
     */
    private const int ROWS_LIMIT = 200;

    public function __construct(
        private ExtensionStatusReader $statuses,
        private DomainRegistry $domains,
        private ExtensionSwitchReader $switches,
        private ExtensionDataReader $data,
        private ExtensionActionsReader $actions,
        private FitFile $verdicts,
        private ExtensionFrames $frames,
        private ExtensionUpdateReader $updates,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ExtensionListData
    {
        $now = $this->statuses->now();
        $extensions = $this->listedExtensions($now);
        $standings = $this->statuses->standingsOf($extensions, $now);
        $versions = $this->versionsOf($extensions, $standings, $now);
        $failedRemoval = $this->statuses->failedRemovalId($now);
        $installed = [];
        $kept = [];
        $counts = $this->data->countsOf($extensions);

        foreach ($extensions as $extension) {
            $standing = $standings[$extension->id];
            $status = $standing->status;

            if ($status->is(ExtensionStatus::NotInstalled)) {
                continue;
            }

            $row = $this->rowOf(
                $extension,
                $standing,
                $versions[$extension->id] ?? [],
                $counts[$extension->id] ?? [],
                $now,
                $failedRemoval->select($extension->id)->isDefined(),
            );

            if ($status->is(ExtensionStatus::KeptData)) {
                $kept[] = $row;
            } else {
                $installed[] = $row;
            }
        }

        $installed = [...$installed, ...$this->copiedRows($now), ...$this->leftOutRows()];

        return ExtensionListData::from([
            'installedTitle' => __('core.pages.settings.extensions.installed'),
            'installed' => $installed,
            'emptyText' => __('core.pages.settings.extensions.empty'),
            'keptTitle' => __('core.pages.settings.extensions.kept'),
            'kept' => $kept,
        ]);
    }

    /**
     * The extensions the list is about, without those only looked at.
     *
     * @param  ExtensionsNow  $now
     * @return Collection<int, Extension>
     */
    private function listedExtensions(ExtensionsNow $now): Collection
    {
        return Extension::query()
            ->listed(array_keys($now->installed), $this->statuses->changingExtensionIds($now))
            ->orderBy('package')
            ->limit(self::ROWS_LIMIT)
            ->get();
    }

    /**
     * The versions the rows name, by the id of their extension and without their files: the one installed and the one an
     * install runs or failed for.
     *
     * @param  Collection<int, Extension>  $extensions
     * @param  array<string, ExtensionStanding>  $standings
     * @param  ExtensionsNow  $now
     * @return array<string, list<ExtensionVersion>>
     */
    private function versionsOf(Collection $extensions, array $standings, ExtensionsNow $now): array
    {
        $ids = [
            ...array_values(array_map(
                static fn (InstalledExtension $entry): string => Str::lower($entry->version),
                $now->installed,
            )),
            ...$extensions->pluck('installed_version_id')->filter(),
            ...array_merge([], ...array_values(array_map(
                static fn (ExtensionStanding $standing): array => [...$standing->versionId],
                $standings,
            ))),
        ];

        $versions = ExtensionVersion::query()
            ->select(['id', 'extension_id', 'version', 'commit', 'facts', 'refusals'])
            ->whereKey(array_values(array_unique($ids)))
            ->limit(self::ROWS_LIMIT * 4)
            ->get();

        $byExtension = [];

        foreach ($versions as $version) {
            $byExtension[$version->extension_id][] = $version;
        }

        return $byExtension;
    }

    /**
     * The row of one extension, with the version it runs, or else one named above.
     *
     * @param  Extension  $extension
     * @param  ExtensionStanding  $standing
     * @param  list<ExtensionVersion>  $versions
     * @param  array<string, int>  $counts  the rows of each of its tables
     * @param  ExtensionsNow  $now
     * @param  bool  $hasFailed  whether its removal failed last
     * @return ExtensionRowData
     */
    private function rowOf(
        Extension $extension,
        ExtensionStanding $standing,
        array $versions,
        array $counts,
        ExtensionsNow $now,
        bool $hasFailed,
    ): ExtensionRowData {
        $status = $standing->status;
        $entry = $now->entryOf($extension->package);
        $running = $entry->getOrElse(null);

        $version = array_find(
            $versions,
            static fn (ExtensionVersion $found): bool => $found->id === $running?->version,
        ) ?? array_last($versions);

        $by = RepositoryAddress::read($extension->address)
            ->map(static fn (RepositoryAddress $address): string => $address->owner)
            ->getOrElse($extension->package);

        $words = Option::fromValue($version)->map(
            static fn (ExtensionVersion $found): string => __('core.pages.settings.extensions.row', [
                'version' => $found->version,
                'by' => $found->facts->authors[0] ?? $by,
            ]),
        );

        $line = match ($status) {
            ExtensionStatus::Installing => $running === null
                ? __('core.pages.settings.extensions.status.installing')
                : __('core.pages.settings.extensions.status.updating'),
            ExtensionStatus::CouldntInstall => __('core.pages.settings.extensions.status.couldnt_install'),
            ExtensionStatus::SwitchedOffFromOutside => __('core.pages.settings.extensions.status.outside'),
            ExtensionStatus::LeftOut => __('core.pages.settings.extensions.status.left_out'),
            ExtensionStatus::Uninstalling => $running === null
                ? __('core.pages.settings.extensions.status.deleting_data')
                : __('core.pages.settings.extensions.status.uninstalling'),
            ExtensionStatus::KeptData => ExtensionActionsReader::countsLineOf($counts),
            default => $words->getOrElse($by),
        };

        $href = match ($status) {
            ExtensionStatus::Installing, ExtensionStatus::CouldntInstall => route(
                'settings.extensions.versions',
                ['version' => $standing->versionId->getOrElse($extension->id)],
                false,
            ),
            default => route('settings.extensions.show', ['extension' => $extension->id], false),
        };

        $isOff = ! $status->is(ExtensionStatus::On);

        $isRemoving = $status->is(ExtensionStatus::Uninstalling);

        $isSettled = ! $isRemoving && ! $status->is(ExtensionStatus::Installing);

        $settled = $isSettled ? $running : null;

        $runs = Option::fromValue($settled)
            ->flatMap(static fn (InstalledExtension $found): Option => Option::fromValue($version)
                ->filter(static fn (ExtensionVersion $held): bool => $held->id === $found->version));

        foreach ($this->updates->lineOf($extension, $runs) as $newer) {
            $line = __('core.pages.settings.extensions.row_newer', [
                'line' => $line,
                'newer' => $newer,
            ]);
        }

        $line = $hasFailed ? __('core.pages.settings.extensions.status.couldnt_uninstall') : $line;
        $switch = $this->switchUnlessRemoving($isRemoving, $extension, $entry);

        $name = ExtensionFrames::nameOf($extension);
        $icon = $this->frames->iconOf($extension, $entry);
        $isKept = $status->is(ExtensionStatus::KeptData);

        $again = Option::fromValue(array_find(
            $versions,
            static fn (ExtensionVersion $found): bool => $found->id === $extension->installed_version_id,
        ));

        $actions = $this->actionsOf($isKept, $extension, $counts, $again);

        $hasMenu = ! $isKept && ! $isRemoving;
        $menu = Option::when($hasMenu, MenuReferenceData::to(ExtensionMenu::class, $extension->id));

        return ExtensionRowData::from([
            'name' => $name,
            'line' => $line,
            'href' => $href,
            'isOff' => $isOff,
            'icon' => $icon,
            'switch' => $switch,
            'actions' => $actions,
            'menu' => $menu,
            'update' => $this->updates->buttonOf($extension, $runs),
        ]);
    }

    /**
     * The extensions that came with a copy of the journal, which only their switch turns.
     *
     * @param  ExtensionsNow  $now
     * @return list<ExtensionRowData>
     */
    private function copiedRows(ExtensionsNow $now): array
    {
        $installed = array_merge([], ...array_values(array_map(
            static fn (InstalledExtension $entry): array => $entry->domains,
            $now->installed,
        )));

        $copied = array_filter(
            $this->domains->switchableByTitle(),
            static fn (Domain $domain): bool => DomainFolder::isPackage($domain)
                && ! in_array($domain::class, $installed, true),
        );

        return array_values(array_map(
            static fn (Domain $domain): ExtensionRowData => ExtensionRowData::from([
                'name' => $domain->title(),
                'line' => __('core.pages.settings.extensions.comes_with_copy'),
                'href' => DomainSettingsAddress::of($domain),
            ]),
            $copied,
        ));
    }

    /**
     * The packages of Composer that do not fit, which Composer alone installs and removes.
     *
     * @return list<ExtensionRowData>
     */
    private function leftOutRows(): array
    {
        return array_map(
            static fn (LeftOutPackage $package): ExtensionRowData => ExtensionRowData::from([
                'name' => $package->package,
                'line' => __('core.pages.settings.extensions.status.doesnt_fit', ['missing' => $package->missing]),
                'isOff' => true,
            ]),
            $this->verdicts->leftOutOfComposer(),
        );
    }

    /**
     * The switch of the extension, unless it is being removed.
     *
     * @param  bool  $isRemoving
     * @param  Extension  $extension
     * @param  Option<InstalledExtension>  $entry
     * @return Option<DomainSwitchData>
     */
    private function switchUnlessRemoving(bool $isRemoving, Extension $extension, Option $entry = new None()): Option
    {
        if ($isRemoving) {
            return new None();
        }

        return $this->switches->of($extension, $entry);
    }

    /**
     * The actions of the row, none when it is not kept.
     *
     * @param  bool  $isKept
     * @param  Extension  $extension
     * @param  array<string, mixed>  $counts
     * @param  Option<mixed>  $again
     * @return ExtensionActionsData
     */
    private function actionsOf(
        bool $isKept,
        Extension $extension,
        array $counts,
        Option $again = new None(),
    ): ExtensionActionsData {
        if (! $isKept) {
            return ExtensionActionsData::from();
        }

        return $this->actions->of($extension, $counts, false, $again);
    }
}

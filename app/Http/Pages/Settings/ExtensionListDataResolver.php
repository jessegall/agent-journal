<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Engine\Extensions\Dto\ExtensionFetchNote;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Extensions\Enums\ExtensionStatus;
use App\Engine\Extensions\ExtensionDataReader;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\ExtensionStatusReader;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ExtensionAccountData;
use App\Http\Data\ExtensionActionsData;
use App\Http\Data\ExtensionFetchData;
use App\Http\Data\ExtensionListData;
use App\Http\Data\ExtensionRowData;
use App\Http\Data\ExtensionRunData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\ExtensionMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\DomainSettingsAddress;
use App\Http\Support\ExtensionActionsReader;
use App\Http\Support\ExtensionRunReader;
use App\Http\Support\ExtensionSwitchReader;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Every installed extension and every one whose data is kept, with the viewer's last look at a link.
 *
 * @implements PageResolver<ExtensionListData>
 */
final readonly class ExtensionListDataResolver implements PageResolver
{
    /**
     * The most extensions the list holds.
     */
    private const int ROWS_LIMIT = 200;

    private const string GITHUB = 'github.com';

    public function __construct(
        private CurrentActor $current,
        private ExtensionStatusReader $statuses,
        private ExtensionList $list,
        private ExtensionFetchNotes $notes,
        private RemoteSettingsReader $remotes,
        private DomainRegistry $domains,
        private ExtensionSwitchReader $switches,
        private ExtensionDataReader $data,
        private ExtensionActionsReader $actions,
        private ExtensionRunReader $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ExtensionListData
    {
        $extensions = Extension::query()->orderBy('package')->limit(self::ROWS_LIMIT)->get();
        $statuses = $this->statuses->statusesOf($extensions);
        $versions = $this->versionsOf($extensions);
        $installed = [];
        $kept = [];
        $counts = $this->data->countsOf($extensions);

        foreach ($extensions as $extension) {
            $status = $statuses[$extension->id];
            $row = $this->rowOf($extension, $status, $versions[$extension->id] ?? [], $counts[$extension->id] ?? []);

            if ($status->is(ExtensionStatus::KeptData)) {
                $kept[] = $row;
            } elseif (! $status->is(ExtensionStatus::NotInstalled)) {
                $installed[] = $row;
            }
        }

        $installed = [...$installed, ...$this->copiedRows()];

        return ExtensionListData::from([
            'fetchUrl' => ReaderActionAddress::withoutRecord(FetchExtensionCommand::class, ReaderActionAddress::QUIET),
            'placeholder' => __('core.pages.settings.extensions.placeholder'),
            'fieldLabel' => __('core.pages.settings.extensions.field_label'),
            'reviewLabel' => __('core.pages.settings.extensions.review'),
            'againLabel' => __('core.pages.settings.extensions.try_again'),
            'likeLabel' => __('core.pages.settings.extensions.like'),
            'examples' => [
                'wren/ticket-board',
                'https://github.com/wren/ticket-board',
                'git@github.com:wren/ticket-board.git',
            ],
            'fetch' => $this->fetchOf(),
            'installedTitle' => __('core.pages.settings.extensions.installed'),
            'installed' => $installed,
            'emptyText' => __('core.pages.settings.extensions.empty'),
            'keptTitle' => __('core.pages.settings.extensions.kept'),
            'kept' => $kept,
        ]);
    }

    /**
     * The version each extension runs and its newest one, by the id of the extension, the newest last, without their
     * files.
     *
     * @param  Collection<int, Extension>  $extensions
     * @return array<string, list<ExtensionVersion>>
     */
    private function versionsOf(Collection $extensions): array
    {
        $extensionIds = $extensions->pluck('id')->map(strval(...))->values()->all();
        $runningIds = array_column($this->list->installed(), 'version');

        $versions = ExtensionVersion::query()
            ->select(['id', 'extension_id', 'version', 'facts', 'created_at'])
            ->newestOrAmong($extensionIds, $runningIds)
            ->oldest('created_at')
            ->oldest('id')
            ->get();

        $byExtension = [];

        foreach ($versions as $version) {
            $byExtension[$version->extension_id][] = $version;
        }

        return $byExtension;
    }

    /**
     * The row of one extension, with the version it runs, or else the newest looked at.
     *
     * @param  Extension  $extension
     * @param  ExtensionStatus  $status
     * @param  list<ExtensionVersion>  $versions
     * @param  array<string, int>  $counts  the rows of each of its tables
     * @return ExtensionRowData
     */
    private function rowOf(
        Extension $extension,
        ExtensionStatus $status,
        array $versions,
        array $counts,
    ): ExtensionRowData {
        $running = array_find(
            $this->list->installed(),
            static fn (InstalledExtension $entry): bool => $entry->package === $extension->package,
        );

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
            ExtensionStatus::Installing => __('core.pages.settings.extensions.status.installing'),
            ExtensionStatus::CouldntInstall => __('core.pages.settings.extensions.status.couldnt_install'),
            ExtensionStatus::Off => __('core.pages.settings.extensions.status.off', ['line' => $words->getOrElse($by)]),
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
                ['version' => Option::fromValue(array_last($versions))->map(
                    static fn (ExtensionVersion $found): string => $found->id,
                )->getOrElse($extension->id)],
                false,
            ),
            default => route('settings.extensions.show', ['extension' => $extension->id], false),
        };

        $isOff = ! $status->is(ExtensionStatus::On);

        $isRemoving = $status->is(ExtensionStatus::Uninstalling);

        $hasFailed = $this->runs->removalOf($extension)->filter(
            static fn (ExtensionRunData $run): bool => $run->isFailed,
        )->isDefined();

        $line = $hasFailed ? __('core.pages.settings.extensions.status.couldnt_uninstall') : $line;
        $switch = $isRemoving ? new None() : $this->switches->of($extension);

        $name = $extension->title->getOrElse($extension->package);
        $isKept = $status->is(ExtensionStatus::KeptData);
        $actions = $isKept ? $this->actions->of($extension, $counts) : new ExtensionActionsData();
        $hasMenu = ! $isKept && ! $isRemoving;
        $menu = Option::when($hasMenu, MenuReferenceData::to(ExtensionMenu::class, $extension->id));

        return new ExtensionRowData(
            $name,
            $line,
            $href,
            $isOff,
            $switch,
            $actions,
            $menu,
        );
    }

    /**
     * The extensions that came with a copy of the journal, which only their switch turns.
     *
     * @return list<ExtensionRowData>
     */
    private function copiedRows(): array
    {
        $installed = array_merge([], ...array_map(
            static fn (InstalledExtension $entry): array => $entry->domains,
            $this->list->installed(),
        ));

        $copied = array_filter(
            $this->domains->switchableByTitle(),
            static fn (Domain $domain): bool => DomainFolder::isPackage($domain)
                && ! in_array($domain::class, $installed, true),
        );

        return array_values(array_map(
            static fn (Domain $domain): ExtensionRowData => new ExtensionRowData(
                $domain->title(),
                __('core.pages.settings.extensions.comes_with_copy'),
                DomainSettingsAddress::of($domain),
            ),
            $copied,
        ));
    }

    /**
     * How the viewer's last look stands; none when they asked for none lately.
     *
     * @return Option<ExtensionFetchData>
     */
    private function fetchOf(): Option
    {
        return $this->notes->of($this->current->actor()->actorId())->map($this->fetchDataOf(...));
    }

    /**
     * @param  ExtensionFetchNote  $note
     * @return ExtensionFetchData
     */
    private function fetchDataOf(ExtensionFetchNote $note): ExtensionFetchData
    {
        $host = $note->host === self::GITHUB ? 'GitHub' : $note->host;

        $values = [
            'repository' => $note->repository,
            'host' => $host,
        ];

        [$title, $text] = match ($note->state) {
            ExtensionFetchState::Looking => [__('core.pages.settings.extensions.looking', $values), new None()],
            ExtensionFetchState::Missing => [
                __('core.pages.settings.extensions.missing', $values),
                new Some(__('core.pages.settings.extensions.missing_text', $values)),
            ],
            ExtensionFetchState::Found => [$note->repository, new None()],
        };

        $accounts = array_map(
            static fn (string $name): ExtensionAccountData => new ExtensionAccountData(
                $name,
                __('core.pages.settings.extensions.cannot_see', ['host' => $host]),
            ),
            $note->accounts,
        );

        $againText = $note->accounts === []
            ? __('core.pages.settings.extensions.again_without_account')
            : __('core.pages.settings.extensions.again', ['account' => $note->accounts[0]]);

        $href = $note->versionId->map(
            static fn (string $id): string => route('settings.extensions.versions', ['version' => $id], false),
        );

        $connectLabel = $note->accounts === []
            ? __('core.pages.settings.extensions.connect')
            : __('core.pages.settings.extensions.connect_another');

        return new ExtensionFetchData(
            $note->state,
            $title,
            $text,
            $accounts,
            $this->remotes->accountsAddress(),
            $connectLabel,
            $againText,
            $href,
            $note->asked,
        );
    }
}

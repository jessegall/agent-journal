<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Drivers\Dto\DriverRelease;
use App\Engine\Drivers\Enums\DriverReleaseStatus;
use App\Engine\Options\Option;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Updates\CommitFormatter;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Enums\VersionStatus;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\VersionData;
use App\Http\Dialogs\UpdateLogDialog;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * The version of the journal in the Updates section, from the status the host updater last wrote.
 *
 * @implements PageResolver<VersionData>
 */
final readonly class VersionDataResolver implements PageResolver
{
    public function __construct(
        private UpdateFolder $folder,
        private AppEnvironment $environment,
        private PresentProviders $providers,
        private ProviderImageDescriber $images,
        private DriverReleaseLog $releases,
        #[Config('journal.developer.source_folder')]
        private string $sourceFolder,
    ) {}

    /**
     * The version with where it stands, the version that runs, the newest one, Show log, and Update now, which is
     * off while the newest version runs. In development it also says where the code comes from. Each driver of the agents
     * in containers follows with its version.
     */
    #[Override]
    public function resolve(): VersionData
    {
        $status = $this->folder->status();
        $state = $status->state(CarbonImmutable::now());
        $isUpToDate = $status->hasNewest() && $state->is(VersionStatus::UpToDate);

        return VersionData::from([
            'fields' => [
                [
                    'label' => __('core.pages.settings.version.state_label'),
                    'value' => $state->label(),
                ],
                [
                    'label' => __('core.pages.settings.version.installed_label'),
                    'value' => CommitFormatter::shownOf($status->installed),
                ],
                ...$status->updated->map($this->updatedField(...))->getOrElse([]),
                [
                    'label' => __('core.pages.settings.version.newest_label'),
                    'value' => CommitFormatter::shownOf($status->newest),
                ],
                ...$this->sourceFields(),
                ...array_map($this->driverField(...), $this->providers->named()),
            ],
            'updateAction' => $this->updateAction($isUpToDate),
            'logAction' => $this->logAction(),
        ]);
    }

    /**
     * The time of the last successful update, shown in the viewer's time zone.
     *
     * @param  CarbonImmutable  $updated
     * @return list<ReaderFieldData>
     */
    private function updatedField(CarbonImmutable $updated): array
    {
        return [ReaderFieldData::from([
            'label' => __('core.pages.settings.version.updated_label'),
            'value' => $updated->toAtomString(),
            'isDayTime' => true,
        ])];
    }

    /**
     * Whether a journal in development runs a checkout of its own or the files of the project; nothing elsewhere.
     *
     * @return list<ReaderFieldData>
     */
    private function sourceFields(): array
    {
        if (! $this->environment->isDevelopment()) {
            return [];
        }

        $source = $this->sourceFolder === ''
            ? __('core.pages.settings.version.project_files')
            : __('core.pages.settings.version.own_copy');

        return [
            ReaderFieldData::from([
                'label' => __('core.pages.settings.version.runs_from_label'),
                'value' => $source,
            ]),
        ];
    }

    /**
     * The driver with the version agents in containers run on, and a newer one that waits or did not work.
     *
     * @param  AccountProvider  $provider
     * @return ReaderFieldData
     */
    private function driverField(AccountProvider $provider): ReaderFieldData
    {
        $version = $this->images->versionOf($provider);

        $news = $this->releases->newest($provider->key())
            ->filter(static fn (DriverRelease $release): bool => version_compare($release->version, $version, '>'));

        return ReaderFieldData::from([
            'label' => $provider->mark()->label,
            'value' => $news->map(self::newsOf($version, ?))->getOrElse($version),
        ]);
    }

    /**
     * The version in use beside the newer one, and whether that waits or did not work.
     */
    private static function newsOf(string $version, DriverRelease $newer): string
    {
        $values = [
            'version' => $version,
            'newer' => $newer->version,
        ];

        if ($newer->status->is(DriverReleaseStatus::Refused)) {
            return __('core.pages.settings.version.driver_failed', $values);
        }

        return __('core.pages.settings.version.driver_soon', $values);
    }

    /**
     * Update now, which cannot be chosen while the newest version runs.
     */
    private function updateAction(bool $isUpToDate): PageActionData
    {
        $label = __('core.pages.settings.version.update_label');
        $action = PageActionData::post($label, route('settings.updates.request'), ['version', 'updateBar', 'system']);

        if ($isUpToDate) {
            return $action->withDisabledReason(__('core.pages.settings.version.up_to_date'));
        }

        return $action;
    }

    /**
     * The action that shows what the last update printed; none before the first update.
     *
     * @return Option<PageActionData>
     */
    private function logAction(): Option
    {
        return Option::when($this->folder->hasLastLog(), UpdateLogDialog::openAction(...));
    }
}

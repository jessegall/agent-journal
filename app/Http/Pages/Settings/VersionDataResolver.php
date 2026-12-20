<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\CommitFormatter;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Enums\VersionStatus;
use App\Http\Data\PageActionData;
use App\Http\Data\UpdateLogDialogData;
use App\Http\Data\VersionData;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonImmutable;
use Override;

/**
 * The version of the journal in the Updates section, from the status the host updater last wrote.
 *
 * @implements PageResolver<VersionData>
 */
final readonly class VersionDataResolver implements PageResolver
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * The version with where it stands, the version that runs, the newest one, Show log, and Update now, which is
     * off while the newest version runs.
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
                [
                    'label' => __('core.pages.settings.version.newest_label'),
                    'value' => CommitFormatter::shownOf($status->newest),
                ],
            ],
            'updateAction' => $this->updateAction($isUpToDate),
            'logDialog' => $this->logDialog(),
        ]);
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
     * The texts of the dialog of the last update's log; none before the first update.
     *
     * @return Option<UpdateLogDialogData>
     */
    private function logDialog(): Option
    {
        if (! $this->folder->hasLastLog()) {
            return None::create();
        }

        return Some::create(UpdateLogDialogData::from([
            'openLabel' => __('core.pages.settings.version.log_dialog.open_label'),
            'title' => __('core.pages.settings.version.log_dialog.title'),
            'readingText' => __('core.pages.settings.version.log_dialog.reading_text'),
            'closeLabel' => __('core.pages.settings.version.log_dialog.close_label'),
        ]));
    }
}

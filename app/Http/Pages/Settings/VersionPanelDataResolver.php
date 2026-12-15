<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Updates\UpdateFolder;
use App\Http\Data\PageActionData;
use App\Http\Data\VersionPanelData;
use App\Http\Pages\Contracts\PageResolver;
use Override;
use PhpOption\Option;

/**
 * The Updates panel's content, from the status the host updater last wrote.
 *
 * @implements PageResolver<VersionPanelData>
 */
final readonly class VersionPanelDataResolver implements PageResolver
{
    /**
     * How many characters of a commit the panel shows.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    public function __construct(private UpdateFolder $folder) {}

    /**
     * The panel with where the version stands, the version that runs, the newest one and Update now.
     */
    #[Override]
    public function resolve(): VersionPanelData
    {
        $status = $this->folder->status();
        $updateLabel = __('core.pages.settings.updates_panel.update_label');
        $requestHref = route('settings.updates.request');

        return VersionPanelData::from([
            'title' => __('core.pages.settings.updates_panel.title'),
            'fields' => [
                [
                    'label' => __('core.pages.settings.updates_panel.state_label'),
                    'value' => $status->state()->label(),
                ],
                [
                    'label' => __('core.pages.settings.updates_panel.installed_label'),
                    'value' => self::commitText($status->installed),
                ],
                [
                    'label' => __('core.pages.settings.updates_panel.newest_label'),
                    'value' => self::commitText($status->newest),
                ],
            ],
            'updateAction' => PageActionData::post($updateLabel, $requestHref, ['updates']),
        ]);
    }

    /**
     * The commit shortened as Git shows it, or the words for one not known yet.
     *
     * @param  Option<string>  $commit
     * @return string
     */
    private static function commitText(Option $commit): string
    {
        $unknownText = __('core.pages.settings.updates_panel.unknown_commit');

        return $commit->map(self::shortCommitOf(...))->getOrElse($unknownText);
    }

    /**
     * The first characters of the commit.
     */
    private static function shortCommitOf(string $commit): string
    {
        return substr($commit, 0, self::SHORT_COMMIT_LENGTH);
    }
}

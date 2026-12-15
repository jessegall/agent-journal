<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Updates\UpdateFolder;
use App\Http\Data\PageActionData;
use App\Http\Data\VersionData;
use App\Http\Pages\Contracts\PageResolver;
use Override;
use PhpOption\Option;

/**
 * The version of the journal in the Updates section, from the status the host updater last wrote.
 *
 * @implements PageResolver<VersionData>
 */
final readonly class VersionDataResolver implements PageResolver
{
    /**
     * How many characters of a commit the section shows.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    public function __construct(private UpdateFolder $folder) {}

    /**
     * The version with where it stands, the version that runs, the newest one and Update now.
     */
    #[Override]
    public function resolve(): VersionData
    {
        $status = $this->folder->status();
        $updateLabel = __('core.pages.settings.version.update_label');
        $requestHref = route('settings.updates.request');

        return VersionData::from([
            'fields' => [
                [
                    'label' => __('core.pages.settings.version.state_label'),
                    'value' => $status->state()->label(),
                ],
                [
                    'label' => __('core.pages.settings.version.installed_label'),
                    'value' => self::commitText($status->installed),
                ],
                [
                    'label' => __('core.pages.settings.version.newest_label'),
                    'value' => self::commitText($status->newest),
                ],
            ],
            'updateAction' => PageActionData::post($updateLabel, $requestHref, ['version']),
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
        $unknownText = __('core.pages.settings.version.unknown_commit');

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

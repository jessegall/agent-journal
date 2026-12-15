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

    /**
     * How many of the last update's lines the section shows.
     */
    private const int LOG_LINES = 200;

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
            'updateAction' => PageActionData::post($updateLabel, $requestHref, ['version', 'updateBar']),
            'lastLog' => $this->folder->lastLog()->map(self::lastLinesOf(...))->getOrElse(null),
            'lastLogLabel' => __('core.pages.settings.version.last_log_label'),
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
    public static function shortCommitOf(string $commit): string
    {
        return substr($commit, 0, self::SHORT_COMMIT_LENGTH);
    }

    /**
     * The last lines of what an update printed.
     */
    private static function lastLinesOf(string $log): string
    {
        $lines = explode(PHP_EOL, rtrim($log));

        return implode(PHP_EOL, array_slice($lines, -self::LOG_LINES));
    }
}

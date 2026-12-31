<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Extensions\Data\ExtensionScreenshotData;
use App\Engine\Extensions\Dto\ExtensionScreenshots;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * Sorts the files of screenshots/ into those that may be shown and those that may not, by their content alone.
 */
final class ScreenshotSorter
{
    public const string FOLDER = 'screenshots/';

    public const int SHOWN_LIMIT = 6;

    public const int BYTES_LIMIT = 1_048_576;

    public const int WIDTH_LIMIT = 3840;

    public const int HEIGHT_LIMIT = 2400;

    private const string NAME_PATTERN = '~^[A-Za-z0-9][A-Za-z0-9._-]{0,80}$~D';

    /**
     * The screenshots in the order of their names.
     *
     * @param  array<string, string>  $files  the contents of each file of the extension by its path
     * @param  array<string, string>  $words  the texts of lang/en by their keys, which hold the captions
     * @return ExtensionScreenshots
     */
    public function sort(array $files, array $words = []): ExtensionScreenshots
    {
        ksort($files, SORT_STRING);

        $shown = [];
        $wrong = [];

        foreach ($files as $path => $contents) {
            if (! str_starts_with($path, self::FOLDER)) {
                continue;
            }

            $name = Str::after($path, self::FOLDER);
            $type = self::typeOf($contents);
            $size = $type->flatMap(static fn (): Option => self::sizeOf($contents));
            $fault = self::faultOf($name, $contents, count($shown), $size);

            foreach ($fault as $reason) {
                $wrong[$name] = $reason;
            }

            if ($fault->isDefined()) {
                continue;
            }

            [$width, $height] = $size->get();

            $shown[] = new ExtensionScreenshotData($name, $type->get(), $width, $height, self::captionOf($name, $words));
        }

        return new ExtensionScreenshots($shown, $wrong);
    }

    /**
     * Why the file is left out; none for one that is shown.
     *
     * @param  string  $name
     * @param  string  $contents
     * @param  int  $count  how many are shown already
     * @param  Option<array{int, int}>  $size  none for a file that is no PNG or WebP
     * @return Option<string>
     */
    private static function faultOf(string $name, string $contents, int $count, Option $size = new None()): Option
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            return new Some('its name may hold letters, digits, dots, dashes and underscores, in screenshots/ itself');
        }

        if (strlen($contents) > self::BYTES_LIMIT) {
            return new Some('it is larger than 1 MB');
        }

        if ($size->isEmpty()) {
            return new Some('it is no PNG or WebP picture');
        }

        [$width, $height] = $size->get();

        if ($width > self::WIDTH_LIMIT || $height > self::HEIGHT_LIMIT) {
            return new Some('it is wider than '.self::WIDTH_LIMIT.' or higher than '.self::HEIGHT_LIMIT.' pixels');
        }

        if ($count >= self::SHOWN_LIMIT) {
            return new Some('only the first '.self::SHOWN_LIMIT.' are shown');
        }

        return new None();
    }

    /**
     * The image type the first bytes say; none for anything but PNG and WebP.
     *
     * @param  string  $contents
     * @return Option<string>
     */
    private static function typeOf(string $contents): Option
    {
        if (str_starts_with($contents, "\x89PNG\r\n\x1a\n")) {
            return new Some('image/png');
        }

        if (str_starts_with($contents, 'RIFF') && substr($contents, 8, 4) === 'WEBP') {
            return new Some('image/webp');
        }

        return new None();
    }

    /**
     * The width and height its header gives; none for one without them.
     *
     * @param  string  $contents
     * @return Option<array{int, int}>
     */
    private static function sizeOf(string $contents): Option
    {
        $read = getimagesizefromstring($contents);

        if ($read === false || $read[0] < 1 || $read[1] < 1) {
            return new None();
        }

        return new Some([$read[0], $read[1]]);
    }

    /**
     * The caption the language file gives the file under screenshots.<name without its ending>.
     *
     * @param  string  $name
     * @param  array<string, string>  $words
     * @return Option<string>
     */
    private static function captionOf(string $name, array $words): Option
    {
        $wanted = '.screenshots.'.pathinfo($name, PATHINFO_FILENAME);
        $key = array_find(array_keys($words), static fn (string $key): bool => str_ends_with($key, $wanted));

        return Option::fromValue($key)->flatMap(static fn (string $found): Option => ExtensionText::lineOf(
            $words[$found],
            ExtensionText::NAME_LIMIT,
        ));
    }
}

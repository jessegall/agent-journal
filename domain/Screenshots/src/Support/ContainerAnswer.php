<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Attributes\RawData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Screenshots\Data\PageReportData;

/**
 * Takes in what the browser's container printed, which a page may have taken over: each field is checked for its type
 * and cut to its limit, and a picture has to be a PNG of a bounded size.
 */
#[RawData('the lines the browser program printed, read here alone')]
final class ContainerAnswer
{
    public const int PICTURE_BYTES_LIMIT = 5_000_000;

    public const int PICTURES_BYTES_LIMIT = 12_000_000;

    public const int SIDE_LIMIT = 4000;

    private const int LINES_LIMIT = 10;

    private const int CHARACTERS_LIMIT = 200;

    private const int SHOTS_LIMIT = 64;

    private int $bytes = 0;

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $lines = [];

    /**
     * @param  list<string>  $printed  the lines the container printed
     */
    public function __construct(array $printed)
    {
        foreach ($printed as $line) {
            $read = json_decode($line, true);

            if (is_array($read) && is_int($read['shot'] ?? null) && count($this->lines) < self::SHOTS_LIMIT) {
                $this->lines[$read['shot']] = $read;
            }
        }
    }

    /**
     * The PNG of the shot; none when there is none that may be given.
     *
     * @param  int  $shot
     * @return Option<string>
     */
    public function pictureOf(int $shot): Option
    {
        if (! isset($this->lines[$shot]['png']) || ! is_string($this->lines[$shot]['png'])) {
            return new None();
        }

        $png = base64_decode($this->lines[$shot]['png'], true);

        if ($png === false || strlen($png) > self::PICTURE_BYTES_LIMIT) {
            return new None();
        }

        $size = @getimagesizefromstring($png);

        if ($size === false || $size[2] !== IMAGETYPE_PNG || max($size[0], $size[1]) > self::SIDE_LIMIT) {
            return new None();
        }

        if ($this->bytes + strlen($png) > self::PICTURES_BYTES_LIMIT) {
            return new None();
        }

        $this->bytes += strlen($png);

        return new Some($png);
    }

    /**
     * What the program noted of the shot's page: each field of the right type, the rest left out.
     */
    public function reportOf(int $shot): PageReportData
    {
        if (! isset($this->lines[$shot]['report']) || ! is_array($this->lines[$shot]['report'])) {
            return PageReportData::from();
        }

        $report = array_filter($this->lines[$shot]['report'], self::isOfItsType(...), ARRAY_FILTER_USE_BOTH);

        foreach (['console', 'unloaded'] as $key) {
            if (isset($report[$key])) {
                $report[$key] = self::linesOf($report[$key]);
            }
        }

        return PageReportData::from($report);
    }

    /**
     * Whether the value is of the type its field takes.
     */
    private static function isOfItsType(mixed $value, int|string $field): bool
    {
        return match ($field) {
            'status' => is_int($value),
            'console', 'unloaded' => is_array($value),
            default => is_bool($value),
        };
    }

    /**
     * The first texts of a list the container printed, each cut.
     *
     * @param  array<mixed>  $lines
     * @return list<string>
     */
    private static function linesOf(array $lines): array
    {
        $texts = array_slice(array_values(array_filter($lines, is_string(...))), 0, self::LINES_LIMIT);

        return array_map(mb_substr(?, 0, self::CHARACTERS_LIMIT), $texts);
    }
}

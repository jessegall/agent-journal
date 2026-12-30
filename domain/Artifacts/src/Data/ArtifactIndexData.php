<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Support\ArtifactLimits;

/**
 * The screens `artifact.json` names, in their order.
 */
final class ArtifactIndexData extends JournalData
{
    private const array SIZES = [
        'desktop' => [1440, 900],
        'laptop' => [1280, 800],
        'phone' => [390, 844],
        'report' => [960, 0],
    ];

    private const int SIDE_LIMIT = 20_000;

    /**
     * @param  list<ArtifactScreenData>  $screens
     */
    public function __construct(public readonly array $screens) {}

    /**
     * What each size with a name measures, in pixels; a report is as long as its content.
     *
     * @return array<string, string>
     */
    public static function sizePrompts(): array
    {
        return array_map(
            static fn (array $size): string => $size[1] === 0
                ? __('artifacts.prompts.sizes.wide', ['width' => $size[0]])
                : "{$size[0]} x {$size[1]}",
            self::SIZES,
        );
    }

    /**
     * The rows of an index that was read before, each with its title, its note and the names of its screens.
     *
     * @param  string  $json
     * @return list<array{title: Option<string>, note: Option<string>, screens: list<string>}>
     */
    public static function rowsOf(string $json): array
    {
        $index = json_decode($json, true);
        $rows = is_array($index) && is_array($index['rows'] ?? null) ? $index['rows'] : [];

        return array_values(array_map(static function (mixed $row): array {
            $screens = is_array($row['screens'] ?? null) ? $row['screens'] : [];

            return [
                'title' => Option::fromValue($row['title'] ?? null)->filter(is_string(...)),
                'note' => Option::fromValue($row['note'] ?? null)->filter(is_string(...)),
                'screens' => array_values(array_filter(array_column($screens, 'name'), is_string(...))),
            ];
        }, $rows));
    }

    /**
     * The index of the file; refused when it names no screen, a size that is none, or a name twice.
     */
    public static function read(string $json, ArtifactType $type): self
    {
        if (strlen($json) > ArtifactLimits::INDEX_BYTE_LIMIT) {
            throw ArtifactRefused::indexTooLarge(ArtifactLimits::INDEX_BYTE_LIMIT);
        }

        $index = json_decode($json, true);

        if (! is_array($index) || ! is_array($index['rows'] ?? null)) {
            throw ArtifactRefused::index();
        }

        self::assertRows($index['rows']);

        $screens = [];

        foreach ($index['rows'] as $row) {
            $entries = is_array($row['screens'] ?? null) ? $row['screens'] : [];

            foreach ($entries as $screen) {
                $named = self::screenOf($screen);

                if (array_key_exists($named->name, $screens)) {
                    throw ArtifactRefused::screenTwice($named->name);
                }

                $screens[$named->name] = $named;
            }
        }

        if ($screens === []) {
            throw ArtifactRefused::index();
        }

        if ($type->is(ArtifactType::Report) && count($screens) > 1) {
            throw ArtifactRefused::reportScreens();
        }

        return new self(array_values($screens));
    }

    /**
     * Refuses more rows than an index takes, and a note longer than one holds.
     *
     * @param  array<array-key, mixed>  $rows
     */
    private static function assertRows(array $rows): void
    {
        if (count($rows) > ArtifactLimits::ROW_LIMIT) {
            throw ArtifactRefused::tooManyRows(ArtifactLimits::ROW_LIMIT);
        }

        foreach ($rows as $row) {
            $note = Option::fromValue($row['note'] ?? null)->filter(is_string(...));

            foreach ($note as $text) {
                if (mb_strlen($text) > ArtifactLimits::NOTE_LIMIT) {
                    throw ArtifactRefused::noteTooLong(ArtifactLimits::NOTE_LIMIT);
                }
            }
        }
    }

    /**
     * One screen of the index; refuses one without a name.
     */
    private static function screenOf(mixed $screen): ArtifactScreenData
    {
        if (! is_array($screen) || ! is_string($screen['name'] ?? null)) {
            throw ArtifactRefused::index();
        }

        $name = $screen['name'];
        $title = is_string($screen['title'] ?? null) ? $screen['title'] : $name;
        [$width, $height] = self::sizeOf($screen['size'] ?? 'laptop', $name);

        return ArtifactScreenData::from([
            'name' => $name,
            'title' => mb_substr($title, 0, 200),
            'width' => $width,
            'height' => $height,
        ]);
    }

    /**
     * The width and height of a size by name, or of two numbers.
     *
     * @param  mixed  $size
     * @param  string  $screen
     * @return array{int, int}
     */
    private static function sizeOf(mixed $size, string $screen): array
    {
        if (is_string($size) && array_key_exists($size, self::SIZES)) {
            return self::SIZES[$size];
        }

        $sides = self::sidesOf($size);

        if (count($sides) !== 2 || ! self::isSide($sides[0]) || ! self::isSide($sides[1])) {
            throw ArtifactRefused::screenSize($screen);
        }

        return [$sides[0], $sides[1]];
    }

    /**
     * The sides of the size.
     *
     * @param  mixed  $size
     * @return list<mixed>
     */
    private static function sidesOf(mixed $size): array
    {
        if (! is_array($size)) {
            return [];
        }

        return array_values($size);
    }

    /**
     * Whether the value is a side a screen can have.
     */
    private static function isSide(mixed $side): bool
    {
        return is_int($side) && $side > 0 && $side <= self::SIDE_LIMIT;
    }
}

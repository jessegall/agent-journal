<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;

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
     * The index of the file; refused when it names no screen, a size that is none, or a name twice.
     */
    public static function read(string $json, ArtifactType $type): self
    {
        $index = json_decode($json, true);

        if (! is_array($index) || ! is_array($index['rows'] ?? null)) {
            throw ArtifactRefused::index();
        }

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
     * @param  mixed  $screen
     * @return ArtifactScreenData
     */
    private static function screenOf(mixed $screen): ArtifactScreenData
    {
        if (! is_array($screen) || ! is_string($screen['name'] ?? null)) {
            throw ArtifactRefused::index();
        }

        $name = $screen['name'];
        $title = is_string($screen['title'] ?? null) ? $screen['title'] : $name;
        [$width, $height] = self::sizeOf($screen['size'] ?? 'laptop', $name);

        return new ArtifactScreenData($name, mb_substr($title, 0, 200), $width, $height);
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

        $sides = is_array($size) ? array_values($size) : [];
        $isSide = static fn (mixed $side): bool => is_int($side) && $side > 0 && $side <= self::SIDE_LIMIT;

        if (count($sides) !== 2 || ! $isSide($sides[0]) || ! $isSide($sides[1])) {
            throw ArtifactRefused::screenSize($screen);
        }

        return [$sides[0], $sides[1]];
    }
}

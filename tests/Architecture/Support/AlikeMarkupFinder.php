<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Finds the pieces of Vue templates that are the same part. Pieces are only compared within a bucket: those of one shape, of
 * one frame, or those that hold one and the same component.
 *
 * @phpstan-import-type PieceElement from MarkupPiece
 *
 * @phpstan-type FileMarkup array{path: string, elements: list<PieceElement>, framed: bool}
 */
final readonly class AlikeMarkupFinder
{
    /**
     * The share of styling classes two pieces must have in common.
     */
    private const float ALIKE_SHARE = 0.8;

    /**
     * The classes pieces of one shape have at least: with fewer they say nothing about how they look.
     */
    private const int SHAPE_CLASS_MINIMUM = 2;

    /**
     * The classes pieces of one shape in two styles have at least.
     */
    private const int STYLE_CLASS_MINIMUM = 3;

    /**
     * The classes pieces that differ in the components they hold always have at least, so a plain column or line around other
     * content is no shared part.
     */
    private const int FRAME_CLASS_MINIMUM = 6;

    /**
     * The elements and the classes a piece has at least to stand for one that holds more, and the share of the larger one it may
     * not be smaller than.
     */
    private const int HELD_ELEMENT_MINIMUM = 4;

    /**
     * The held class minimum.
     */
    private const int HELD_CLASS_MINIMUM = 8;

    /**
     * The held size share.
     */
    private const float HELD_SIZE_SHARE = 0.5;

    /**
     * What a file keeps of its template: its elements, and whether the file is a frame, one element around its slot.
     *
     * @param  string  $path
     * @param  string  $code
     * @return FileMarkup
     */
    public static function markupOf(string $path, string $code): array
    {
        $content = VueTemplateReader::contentOf($code);
        $root = $content[0] ?? null;

        $isFramed = count($content) === 1 && $root instanceof VueElement && $root->isPlain()
            && array_map(static fn (VueElement $child): string => $child->tag, $root->elements()) === ['slot'];

        return [
            'path' => $path,
            'elements' => MarkupPiece::elementsOf($content),
            'framed' => $isFramed,
        ];
    }

    /**
     * The groups of pieces that are the same part, the largest first; a piece inside a larger shared one is left out.
     *
     * @param  list<FileMarkup>  $files
     * @return list<MarkupGroup>
     */
    public static function groupsOf(array $files): array
    {
        usort($files, static fn (array $one, array $other): int => $one['path'] <=> $other['path']);

        $pieces = array_merge([], ...array_map(self::piecesOf(...), $files));
        $frames = self::framesOf($files);
        $styled = array_map(static fn (MarkupPiece $piece): StyledPiece => StyledPiece::of($piece, $frames), $pieces);

        return self::largest([
            ...self::groupsByClasses($pieces),
            ...self::groupsBySettings($pieces),
            ...self::groupsAround(self::byComponent($styled)),
        ]);
    }

    /**
     * @param  FileMarkup  $file
     * @return list<MarkupPiece>
     */
    private static function piecesOf(array $file): array
    {
        return MarkupPiece::piecesOf($file['path'], $file['elements']);
    }

    /**
     * The pieces of one shape, or of one shape around other components, that share their classes.
     *
     * @param  list<MarkupPiece>  $pieces
     * @return list<MarkupGroup>
     */
    private static function groupsByClasses(array $pieces): array
    {
        $shapes = [];
        $frames = [];

        foreach ($pieces as $piece) {
            $classes = array_column($piece->outline(), 'classes');
            $drawn = array_column($piece->drawnElements(), 'fixed');

            if (self::countOf($classes) >= self::SHAPE_CLASS_MINIMUM) {
                $shapes[$piece->elements[0]['shape']][] = [
                    $piece,
                    $classes,
                ];
            }

            if (self::countOf($drawn) >= self::FRAME_CLASS_MINIMUM) {
                $frames[$piece->elements[0]['frame']][] = [
                    $piece,
                    $drawn,
                ];
            }
        }

        return [
            ...self::groupsIn($shapes, MarkupLikeness::Same),
            ...self::groupsIn($frames, MarkupLikeness::Framed),
        ];
    }

    /**
     * The pieces of one shape whose classes set the same, whatever the values.
     *
     * @param  list<MarkupPiece>  $pieces
     * @return list<MarkupGroup>
     */
    private static function groupsBySettings(array $pieces): array
    {
        $buckets = [];

        foreach ($pieces as $piece) {
            $settings = array_map(self::settingsOf(...), $piece->outline());

            if (self::countOf($settings) >= self::STYLE_CLASS_MINIMUM) {
                $buckets[$piece->elements[0]['shape']][] = [
                    $piece,
                    $settings,
                ];
            }
        }

        return self::groupsIn($buckets, MarkupLikeness::Styled);
    }

    /**
     * What the classes of the element set.
     *
     * @param  PieceElement  $element
     * @return list<string>
     */
    private static function settingsOf(array $element): array
    {
        return array_map(StyleClassReader::settingOf(...), $element['classes']);
    }

    /**
     * The pieces large enough to stand for one that holds more, by each component in them.
     *
     * @param  list<StyledPiece>  $styled
     * @return array<string, list<StyledPiece>>
     */
    private static function byComponent(array $styled): array
    {
        $buckets = [];

        foreach ($styled as $piece) {
            $isLargeEnough = $piece->piece->size() >= self::HELD_ELEMENT_MINIMUM
                && $piece->settingCount() >= self::HELD_CLASS_MINIMUM;

            foreach ($isLargeEnough ? $piece->components() : [] as $component) {
                $buckets[$component][] = $piece;
            }
        }

        return $buckets;
    }

    /**
     * The pieces of each bucket that share their classes element by element, each with the first piece it is alike.
     *
     * @param  array<string, list<array{MarkupPiece, list<list<string>>}>>  $buckets
     * @param  MarkupLikeness  $likeness
     * @return list<MarkupGroup>
     */
    private static function groupsIn(array $buckets, MarkupLikeness $likeness): array
    {
        $groups = [];

        foreach ($buckets as $bucket) {
            $found = [];

            foreach ($bucket as [$piece, $classes]) {
                $isAlike = static fn (array $group): bool => self::likeness($group['classes'], $classes) >= self::ALIKE_SHARE;
                $position = array_find_key($found, $isAlike);

                if ($position === null) {
                    $found[] = [
                        'classes' => $classes,
                        'pieces' => [
                            $piece,
                        ],
                    ];
                } else {
                    $found[$position]['pieces'][] = $piece;
                }
            }

            foreach ($found as $group) {
                $groups[] = new MarkupGroup($group['pieces'], $likeness);
            }
        }

        return array_values(array_filter($groups, static fn (MarkupGroup $group): bool => count($group->pieces) > 1));
    }

    /**
     * The pieces around one and the same component where the larger holds the smaller.
     *
     * @param  array<string, list<StyledPiece>>  $components
     * @return list<MarkupGroup>
     */
    private static function groupsAround(array $components): array
    {
        $groups = [];

        foreach ($components as $styled) {
            usort($styled, static fn (StyledPiece $one, StyledPiece $other): int => $other->piece->size() <=> $one->piece->size());

            foreach ($styled as $position => $larger) {
                $pieces = [$larger->piece];

                foreach (array_slice($styled, $position + 1) as $smaller) {
                    $isLargeEnough = $smaller->piece->size() >= $larger->piece->size() * self::HELD_SIZE_SHARE;
                    $isApart = ! array_any($pieces, static fn (MarkupPiece $piece): bool => $piece->holds($smaller->piece));

                    if ($isLargeEnough && $isApart && $larger->holds($smaller, self::ALIKE_SHARE)) {
                        $pieces[] = $smaller->piece;
                    }
                }

                if (count($pieces) > 1) {
                    $groups[] = new MarkupGroup($pieces, MarkupLikeness::Styled);
                }
            }
        }

        return $groups;
    }

    /**
     * The groups with the largest pieces, each place in one group only. Of the pieces of one shape that stand inside a
     * larger shared one, the first stays when the same part stands elsewhere too.
     *
     * @param  list<MarkupGroup>  $groups
     * @return list<MarkupGroup>
     */
    private static function largest(array $groups): array
    {
        usort($groups, MarkupGroup::compare(...));

        $kept = [];
        $taken = [];

        foreach ($groups as $group) {
            $isInside = static fn (MarkupPiece $piece): bool => array_any(
                $taken[$piece->path] ?? [],
                static fn (MarkupPiece $larger): bool => $larger->holds($piece),
            );

            $outside = array_values(array_filter($group->pieces, static fn (MarkupPiece $piece): bool => ! $isInside($piece)));
            $inside = array_values(array_filter($group->pieces, $isInside));
            $keepsOne = $outside !== [] && $group->likeness->isNot(MarkupLikeness::Framed);

            $pieces = [
                ...$outside,
                ...array_slice($inside, 0, $keepsOne ? 1 : 0),
            ];

            if (count($pieces) < 2) {
                continue;
            }

            $kept[] = new MarkupGroup($pieces, $group->likeness);

            foreach ($pieces as $piece) {
                $taken[$piece->path][] = $piece;
            }
        }

        return $kept;
    }

    /**
     * The one element around the slot of each component that is a frame, by the component's name.
     *
     * @param  list<FileMarkup>  $files
     * @return array<string, PieceElement>
     */
    private static function framesOf(array $files): array
    {
        $frames = [];

        foreach ($files as $file) {
            if ($file['framed']) {
                $frames[basename($file['path'], '.vue')] ??= $file['elements'][0];
            }
        }

        return $frames;
    }

    /**
     * The share of classes two pieces of one shape have in common, element by element.
     *
     * @param  list<list<string>>  $one
     * @param  list<list<string>>  $other
     * @return float
     */
    private static function likeness(array $one, array $other): float
    {
        $common = 0;

        foreach ($one as $position => $classes) {
            $common += StyledPiece::commonCount($classes, $other[$position] ?? []);
        }

        return $common / max(self::countOf($one), self::countOf($other), 1);
    }

    /**
     * @param  list<list<string>>  $classes
     * @return int
     */
    private static function countOf(array $classes): int
    {
        return array_sum(array_map(count(...), $classes));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Measures how deep the elements of a template stand in each other.
 */
final readonly class TemplateDepth
{
    /**
     * The most levels a template nests.
     */
    public const int LIMIT = 6;

    /**
     * The markup in the content past the limit, in the order they are written.
     *
     * @param  list<VueElement|VueText>  $content
     * @return list<DeepMarkup>
     */
    public static function deepMarkupIn(array $content): array
    {
        $deep = [];

        foreach (self::elementsOf($content) as $element) {
            $deep = [
                ...$deep,
                ...self::deepMarkupUnder([$element]),
            ];
        }

        return $deep;
    }

    /**
     * How many levels the elements have, themselves the first; none for text alone.
     *
     * @param  list<VueElement|VueText>  $content
     * @return int
     */
    public static function levelsOf(array $content): int
    {
        $levels = array_map(
            static fn (VueElement $element): int => 1 + self::levelsOf($element->children),
            self::elementsOf($content),
        );

        return max([0, ...$levels]);
    }

    /**
     * @param  non-empty-list<VueElement>  $around  the elements from the outermost to the one to look under
     * @return list<DeepMarkup>
     */
    private static function deepMarkupUnder(array $around): array
    {
        $children = array_last($around)->elements();

        if ($children === []) {
            return [];
        }

        if (count($around) >= self::LIMIT) {
            return [
                new DeepMarkup($around, $children[0], count($around) + self::levelsOf($children)),
            ];
        }

        return array_merge(...array_map(
            static fn (VueElement $child): array => self::deepMarkupUnder([...$around, $child]),
            $children,
        ));
    }

    /**
     * @param  list<VueElement|VueText>  $content
     * @return list<VueElement>
     */
    private static function elementsOf(array $content): array
    {
        return array_values(array_filter($content, static fn (VueElement|VueText $node): bool => $node instanceof VueElement));
    }
}

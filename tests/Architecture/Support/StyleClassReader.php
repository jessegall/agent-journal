<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Reads the styling classes of an element of a Vue template, the bound ones included, and what each of them sets.
 */
final readonly class StyleClassReader
{
    /**
     * A quoted text in a bound class that is compared with, so no class.
     */
    private const string COMPARED = '/[!=]==?\s*(?:"[^"]*"|\'[^\']*\'|`[^`]*`)/';

    /**
     * The quoted.
     */
    private const string QUOTED = '/"([^"]*)"|\'([^\']*)\'|`([^`]*)`/';

    /**
     * A class named as the key of an object without quotes, such as { truncate: isLong }.
     */
    private const string KEY = '/[{,]\s*([a-z][a-z0-9]*)\s*:/';

    /**
     * What a class with no value of its own sets.
     */
    private const array SETTINGS = [
        'flex' => 'display',
        'inline-flex' => 'display',
        'block' => 'display',
        'inline-block' => 'display',
        'inline' => 'display',
        'grid' => 'display',
        'inline-grid' => 'display',
        'contents' => 'display',
        'hidden' => 'display',
        'flex-col' => 'direction',
        'flex-row' => 'direction',
        'flex-wrap' => 'wrap',
        'flex-nowrap' => 'wrap',
        'grow' => 'flex',
        'shrink' => 'flex',
        'relative' => 'position',
        'absolute' => 'position',
        'fixed' => 'position',
        'sticky' => 'position',
        'static' => 'position',
        'uppercase' => 'case',
        'lowercase' => 'case',
        'capitalize' => 'case',
        'border' => 'border',
        'rounded' => 'rounded',
    ];

    /**
     * Every class the element may have, sorted, each once.
     *
     * @param  VueElement  $element
     * @return list<string>
     */
    public static function classesOf(VueElement $element): array
    {
        $bound = $element->attribute(':class')->value ?? $element->attribute('v-bind:class')->value ?? '';

        $classes = [
            ...self::fixedClassesOf($element),
            ...self::split(self::boundWords($bound)),
        ];

        sort($classes);

        return array_values(array_unique($classes));
    }

    /**
     * The classes the element always has, sorted, each once.
     *
     * @param  VueElement  $element
     * @return list<string>
     */
    public static function fixedClassesOf(VueElement $element): array
    {
        $classes = self::split($element->attribute('class')->value ?? '');

        sort($classes);

        return array_values(array_unique($classes));
    }

    /**
     * @param  string  $classes
     * @return list<string>
     */
    public static function split(string $classes): array
    {
        return preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * What the class sets, without the value it gives it: text for text-small, hover:bg for hover:bg-raised.
     */
    public static function settingOf(string $class): string
    {
        $isStated = preg_match('/^((?:(?:\[[^\]]*\]|[^:\[\]])+:)+)(.+)$/', $class, $match) === 1;
        $state = $isStated ? $match[1] : '';
        $name = ltrim($isStated ? $match[2] : $class, '-!');

        if (isset(self::SETTINGS[$name])) {
            return $state.self::SETTINGS[$name];
        }

        if (preg_match('/^border(?:-[xytblrse])?$/', $name) === 1) {
            return $state.$name;
        }

        if (preg_match('/^(border(?:-[xytblrse])?)-/', $name) === 1) {
            return $state.'border-color';
        }

        if (preg_match('/^(?:flex|grow|shrink|basis)-/', $name) === 1) {
            return $state.'flex';
        }

        $withoutValue = (string) preg_replace('/-(?:\[.*|\(.*|[^-]*)$/', '', $name);
        $isSided = preg_match('/^(?:(?:min|max)-[wh]|(?:overflow|gap|space|inset)-[xy])(?=-)/', $name, $side) === 1;

        return $state.($isSided ? $side[0] : explode('-', $withoutValue)[0]);
    }

    /**
     * The words a bound class may add: its quoted texts and its plain keys, without those it only compares with.
     */
    private static function boundWords(string $expression): string
    {
        $given = (string) preg_replace(self::COMPARED, '', $expression);

        preg_match_all(self::QUOTED, $given, $quoted);
        preg_match_all(self::KEY, (string) preg_replace(self::QUOTED, '', $given), $keys);

        $words = implode(' ', [...$quoted[1], ...$quoted[2], ...$quoted[3], ...$keys[1]]);

        return (string) preg_replace('/\$\{.*?\}/', ' ', $words);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\Option;

/**
 * Counts the elements of a screen as they are drawn: a `use`, a clip and a marker count all that they repeat.
 */
final readonly class DrawnCount
{
    private const int DRAWN_LIMIT = 50_000;

    private const array SHAPES = ['path', 'line', 'polyline', 'polygon', 'rect', 'circle', 'ellipse'];

    private const array MARKERS = ['marker', 'marker-start', 'marker-mid', 'marker-end'];

    private const string IN_STYLE = '/(?:^|;)(marker(?:-start|-mid|-end)?|clip-path):[^;]*?url\(#([^)]*)\)/i';

    private const string REFERENCE = '/url\(#([^)]*)\)/';

    private const string NUMBER = '/[+-]?(?:\d*\.\d+|\d+)(?:[eE][+-]?\d+)?/';

    /**
     * Refuses a screen that draws too much or names something that names something itself, and takes out each `use`
     * that names no symbol.
     */
    public function check(StillElement $body, LeftOut $leftOut): void
    {
        [$byId, $marked] = $this->read($body);
        $sizes = [];
        $drawn = 0;
        $stack = [[$body, []]];

        while ($stack !== []) {
            [$element, $markers] = array_pop($stack);
            $drawn++;

            $markers = [...$markers, ...$this->referencesOf($element, self::MARKERS)];

            if ($markers !== [] && $element->isSvg && $element->name === 'use') {
                throw new ScreenNotShown(NotShownReason::DrawsItself);
            }

            foreach ($this->namedBy($element, $markers, $byId, $leftOut) as [$target, $times]) {
                $id = $target->attribute('id')->get();

                if (isset($marked[spl_object_id($target)])) {
                    throw new ScreenNotShown(NotShownReason::DrawsItself);
                }

                $sizes[$id] ??= $this->sizeOfNamed($target);

                $drawn += $sizes[$id] * $times;
            }

            if ($drawn > self::DRAWN_LIMIT) {
                throw new ScreenNotShown(NotShownReason::TooMuchDrawn);
            }

            foreach ($element->children as $child) {
                if ($child instanceof StillElement) {
                    $stack[] = [$child, $markers];
                }
            }
        }
    }

    /**
     * The first element of each id, and the elements that get a marker from one around them.
     *
     * @param  StillElement  $body
     * @return array{array<string, StillElement>, array<int, true>}
     */
    private function read(StillElement $body): array
    {
        $byId = [];
        $marked = [];
        $stack = [[$body, false]];

        while ($stack !== []) {
            [$element, $isUnderMarker] = array_pop($stack);

            if ($element->has('id')) {
                $byId[$element->attribute('id')->get()] ??= $element;
            }

            if ($isUnderMarker) {
                $marked[spl_object_id($element)] = true;
            }

            $isMarking = $this->isMarking($element, $isUnderMarker);

            for ($at = count($element->children) - 1; $at >= 0; $at--) {
                if ($element->children[$at] instanceof StillElement) {
                    $stack[] = [$element->children[$at], $isMarking];
                }
            }
        }

        return [$byId, $marked];
    }

    /**
     * Whether the element stands under a marker or names one.
     */
    private function isMarking(StillElement $element, bool $isUnderMarker): bool
    {
        return $isUnderMarker || $this->referencesOf($element, self::MARKERS) !== [];
    }

    /**
     * Whether the element draws another one.
     */
    private function isNaming(StillElement $element): bool
    {
        $isUse = $element->isSvg && $element->name === 'use' && $element->has('href');

        return $isUse || $this->referencesOf($element, [...self::MARKERS, 'clip-path']) !== [];
    }

    /**
     * What the element names, each with how many times it is drawn for it.
     *
     * @param  StillElement  $element
     * @param  list<array{string, string}>  $markers  the markers of the element and of those around it
     * @param  array<string, StillElement>  $byId
     * @param  LeftOut  $leftOut
     * @return list<array{StillElement, int}>
     */
    private function namedBy(StillElement $element, array $markers, array $byId, LeftOut $leftOut): array
    {
        $named = [];

        if ($element->isSvg && $element->name === 'use') {
            $named = $this->usedBy($element, $byId, $leftOut);
        }

        foreach ($this->referencesOf($element, ['clip-path']) as [, $id]) {
            foreach (self::elementNamed($byId, $id, 'clipPath') as $clip) {
                $named[] = [$clip, 1];
            }
        }

        if (! $element->isSvg || ! in_array($element->name, self::SHAPES, true)) {
            return $named;
        }

        foreach ($markers as [$property, $id]) {
            $isOnce = $property === 'marker-start' || $property === 'marker-end';

            foreach (self::elementNamed($byId, $id, 'marker') as $marker) {
                $named[] = [$marker, $this->timesDrawn($isOnce, $element)];
            }
        }

        return $named;
    }

    /**
     * The symbol a use draws; a use that names none loses its address.
     *
     * @param  StillElement  $element
     * @param  array<string, StillElement>  $byId
     * @param  LeftOut  $leftOut
     * @return list<array{StillElement, int}>
     */
    private function usedBy(StillElement $element, array $byId, LeftOut $leftOut): array
    {
        foreach ($element->attribute('href') as $address) {
            foreach (self::elementNamed($byId, substr($address, 1), 'symbol') as $symbol) {
                return [[$symbol, 1]];
            }

            $element->remove('href');

            $leftOut->add(LeftOutReason::UseSymbol);
        }

        return [];
    }

    /**
     * The element with the id, when it is one of this name.
     *
     * @param  array<string, StillElement>  $byId
     * @param  string  $id
     * @param  string  $name
     * @return Option<StillElement>
     */
    private static function elementNamed(array $byId, string $id, string $name): Option
    {
        return Option::given($byId[$id] ?? null)
            ->filter(static fn (StillElement $found): bool => $found->name === $name);
    }

    /**
     * The references of the element by these properties, from its attributes and its style.
     *
     * @param  StillElement  $element
     * @param  list<string>  $properties
     * @return list<array{string, string}>
     */
    private function referencesOf(StillElement $element, array $properties): array
    {
        $references = [];

        foreach ($properties as $property) {
            if (isset($element->attributes[$property]) && preg_match(self::REFERENCE, $element->attributes[$property], $found) === 1) {
                $references[] = [$property, $found[1]];
            }
        }

        foreach (array_intersect_key($element->attributes, ['style' => true]) as $style) {
            preg_match_all(self::IN_STYLE, $style, $styled, PREG_SET_ORDER);

            foreach ($styled as $found) {
                if (in_array(strtolower($found[1]), $properties, true)) {
                    $references[] = [strtolower($found[1]), $found[2]];
                }
            }
        }

        return $references;
    }

    /**
     * How many elements the named one holds, refused when one of them names something itself.
     */
    private function sizeOfNamed(StillElement $named): int
    {
        $size = 0;
        $stack = [$named];

        while ($stack !== []) {
            $element = array_pop($stack);
            $size++;

            if ($this->isNaming($element)) {
                throw new ScreenNotShown(NotShownReason::DrawsItself);
            }

            if ($size > self::DRAWN_LIMIT) {
                throw new ScreenNotShown(NotShownReason::TooMuchDrawn);
            }

            foreach ($element->children as $child) {
                if ($child instanceof StillElement) {
                    $stack[] = $child;
                }
            }
        }

        return $size;
    }

    /**
     * The most points a shape can have: each number of its path or list of points.
     */
    private function pointsOf(StillElement $shape): int
    {
        $drawn = implode(' ', array_intersect_key($shape->attributes, [
            'd' => true,
            'points' => true,
        ]));

        return max(5, (int) preg_match_all(self::NUMBER, $drawn));
    }

    /**
     * How often the marker is drawn.
     */
    private function timesDrawn(bool $isOnce, StillElement $element): int
    {
        if ($isOnce) {
            return 1;
        }

        return $this->pointsOf($element);
    }
}

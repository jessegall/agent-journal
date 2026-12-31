<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Counts the elements of a screen as they are drawn: a `use`, a clip and a marker count all that they repeat.
 */
final readonly class DrawnCount
{
    private const int DRAWN_LIMIT = 50_000;

    /**
     * How many names may lead into each other, so neither this walk nor the browser goes deeper.
     */
    private const int DEPTH_LIMIT = 32;

    private const array SHAPES = ['path', 'line', 'polyline', 'polygon', 'rect', 'circle', 'ellipse'];

    private const array MARKERS = ['marker', 'marker-start', 'marker-mid', 'marker-end'];

    private const string IN_STYLE = '/(?:^|;)(marker(?:-start|-mid|-end)?|clip-path):[^;]*?url\(#([^)]*)\)/i';

    private const string REFERENCE = '/url\(#([^)]*)\)/';

    private const string NUMBER = '/[+-]?(?:\d*\.\d+|\d+)(?:[eE][+-]?\d+)?/';

    /**
     * Refuses a screen that draws too much, or names something that leads back to itself, and takes out each `use` that
     * names no symbol.
     */
    public function check(StillElement $body, LeftOut $leftOut): void
    {
        [$byId, $inherited] = $this->read($body);

        $walk = new DrawnWalk($byId, $inherited, $leftOut);

        $this->sizeOf($body, DrawnContext::none(), $walk);
    }

    /**
     * How many elements are drawn for this one with all it names, and how many names deep that goes.
     *
     * @param  StillElement  $element
     * @param  DrawnContext  $context  the markers the element gets from those around it
     * @param  DrawnWalk  $walk
     * @return DrawnSize
     */
    private function sizeOf(StillElement $element, DrawnContext $context, DrawnWalk $walk): DrawnSize
    {
        $key = $context->keyOf($element);

        foreach ($walk->sizeOf($key) as $known) {
            return $known;
        }

        $markers = $context->with($this->referencesOf($element, self::MARKERS), $walk);
        $elements = 1;
        $depth = 0;

        foreach ($this->namedBy($element, $markers, $walk) as $named) {
            $target = $this->sizeOfNamed($named, $walk);
            $elements += $target->elements * $named->times;
            $depth = max($depth, $target->depth + 1);

            $this->assertDrawable($elements, $depth);
        }

        foreach ($element->children as $child) {
            if ($child instanceof StillElement) {
                $below = $this->sizeOf($child, $markers, $walk);
                $elements += $below->elements;
                $depth = max($depth, $below->depth);

                $this->assertDrawable($elements, $depth);
            }
        }

        $found = new DrawnSize($elements, $depth);

        $walk->keep($key, $found);

        return $found;
    }

    /**
     * The size of a named element, refused when it is one of those it is named from.
     */
    private function sizeOfNamed(NamedElement $named, DrawnWalk $walk): DrawnSize
    {
        $key = $named->context->keyOf($named->element);

        $walk->enter($key, $named->element->attribute('id')->getOrElse($named->element->name));

        $this->assertDrawable(1, $walk->depth());

        $size = $this->sizeOf($named->element, $named->context, $walk);

        $walk->leave($key);

        return $size;
    }

    /**
     * Refuses more elements than are drawn, or names that go too deep.
     */
    private function assertDrawable(int $elements, int $depth): void
    {
        if ($elements > self::DRAWN_LIMIT) {
            throw new ScreenNotShown(NotShownReason::TooMuchDrawn);
        }

        if ($depth > self::DEPTH_LIMIT) {
            throw new ScreenNotShown(NotShownReason::TooDeep);
        }
    }

    /**
     * The first element of each id, and for each of those the markers it gets from the elements around it.
     *
     * @param  StillElement  $body
     * @return array{array<string, StillElement>, array<string, list<array{string, string}>>}
     */
    private function read(StillElement $body): array
    {
        $byId = [];
        $inherited = [];
        $stack = [[$body, []]];

        while ($stack !== []) {
            [$element, $markers] = array_pop($stack);

            foreach ($element->attribute('id') as $id) {
                if (! isset($byId[$id])) {
                    $byId[$id] = $element;

                    $inherited[$id] = $markers;
                }
            }

            $own = $this->referencesOf($element, self::MARKERS);

            if ($own !== []) {
                $markers = [...$markers, ...$own];
            }

            for ($at = count($element->children) - 1; $at >= 0; $at--) {
                if ($element->children[$at] instanceof StillElement) {
                    $stack[] = [$element->children[$at], $markers];
                }
            }
        }

        return [$byId, $inherited];
    }

    /**
     * What the element names, each with how many times it is drawn for it and the markers it gets there.
     *
     * @param  StillElement  $element
     * @param  DrawnContext  $markers  the markers of the element and of those around it
     * @param  DrawnWalk  $walk
     * @return list<NamedElement>
     */
    private function namedBy(StillElement $element, DrawnContext $markers, DrawnWalk $walk): array
    {
        $named = [];

        if ($element->isSvg && $element->name === 'use') {
            foreach ($this->usedBy($element, $walk) as $symbol) {
                $named[] = new NamedElement($symbol, 1, $markers);
            }
        }

        foreach ($this->referencesOf($element, ['clip-path']) as [, $id]) {
            foreach (self::elementNamed($walk->byId, $id, 'clipPath') as $clip) {
                $named[] = new NamedElement($clip, 1, $walk->contextOf($id));
            }
        }

        if (! $element->isSvg || ! in_array($element->name, self::SHAPES, true)) {
            return $named;
        }

        foreach ($markers->references as [$property, $id]) {
            $isOnce = $property === 'marker-start' || $property === 'marker-end';

            foreach (self::elementNamed($walk->byId, $id, 'marker') as $marker) {
                $times = $this->timesDrawn($isOnce, $element);

                $named[] = new NamedElement($marker, $times, $walk->contextOf($id));
            }
        }

        return $named;
    }

    /**
     * The symbol a use draws; a use that names none loses its address.
     *
     * @param  StillElement  $element
     * @param  DrawnWalk  $walk
     * @return Option<StillElement>
     */
    private function usedBy(StillElement $element, DrawnWalk $walk): Option
    {
        foreach ($element->attribute('href') as $address) {
            foreach (self::elementNamed($walk->byId, substr($address, 1), 'symbol') as $symbol) {
                return new Some($symbol);
            }

            $element->remove('href');

            $walk->leftOut->add(LeftOutReason::UseSymbol);
        }

        return new None();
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

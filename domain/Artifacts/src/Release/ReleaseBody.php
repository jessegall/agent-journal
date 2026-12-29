<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

use Domain\Artifacts\Still\StillElement;

/**
 * Builds the body of the public copy: without what is hidden, what only its maker reads, and a block that could close.
 */
final readonly class ReleaseBody
{
    /**
     * The attributes that name other elements by their id, one id or several.
     */
    private const array ID_LISTS = [
        'for',
        'headers',
        'aria-labelledby',
        'aria-describedby',
        'aria-controls',
        'aria-owns',
        'aria-activedescendant',
        'aria-details',
        'aria-flowto',
        'aria-errormessage',
    ];

    public function __construct(private ReleaseCss $css, private Named $named) {}

    /**
     * The body with what may stay; the classes and ids nothing names go when `trim` runs.
     */
    public function of(StillElement $element): StillElement
    {
        $copy = $this->renamed($element);

        foreach ($element->attributes as $name => $value) {
            $this->keep($copy, $name, $value);
        }

        foreach ($element->children as $child) {
            if (is_string($child)) {
                $copy->children[] = $child;
            } elseif (! $this->isHidden($child)) {
                $copy->children[] = $this->of($child);
            }
        }

        return $copy;
    }

    /**
     * Takes out every class and id nothing names.
     */
    public function trim(StillElement $element): void
    {
        if (isset($element->attributes['id']) && ! $this->named->isId($element->attributes['id'])) {
            unset($element->attributes['id']);
        }

        if (isset($element->attributes['class'])) {
            $kept = array_filter($this->listOf($element->attributes['class']), $this->named->isClass(...));

            if ($kept === []) {
                unset($element->attributes['class']);
            } else {
                $element->attributes['class'] = implode(' ', $kept);
            }
        }

        foreach ($element->children as $child) {
            if ($child instanceof StillElement) {
                $this->trim($child);
            }
        }
    }

    /**
     * The element under the name it is written with.
     */
    private function renamed(StillElement $element): StillElement
    {
        if ($element->isSvg || ! isset(ReleaseCss::PLAIN_BLOCKS[$element->name])) {
            return new StillElement($element->name, $element->isSvg);
        }

        $copy = new StillElement('div');

        $copy->attributes['class'] = ReleaseCss::PLAIN_BLOCKS[$element->name];

        return $copy;
    }

    /**
     * Puts the attribute on the copy when it may stay, and notes what it names.
     */
    private function keep(StillElement $copy, string $name, string $value): void
    {
        $isAnnotation = str_starts_with($name, 'data-') || ($name === 'open' && $copy->name === 'div');

        if ($isAnnotation) {
            return;
        }

        if ($name === 'style') {
            $written = $this->css->declarations($value);

            if (filled($written)) {
                $copy->attributes[$name] = $written;
            }

            return;
        }

        if (! $this->css->keepsValue($value)) {
            return;
        }

        if ($name === 'class') {
            $classes = isset($copy->attributes[$name]) ? "{$copy->attributes[$name]} {$value}" : $value;
            $copy->attributes[$name] = trim($classes);

            return;
        }

        if ($name === 'href' && str_starts_with($value, '#')) {
            $this->named->id(substr($value, 1));
        }

        if (in_array($name, self::ID_LISTS, true)) {
            array_map($this->named->id(...), $this->listOf($value));
        }

        $copy->attributes[$name] = $value;
    }

    /**
     * Whether the element says of itself that it is not shown.
     */
    private function isHidden(StillElement $element): bool
    {
        return isset($element->attributes['hidden'])
            || (isset($element->attributes['style']) && $this->css->hidesItself($element->attributes['style']));
    }

    /**
     * The names of a list that space separates.
     *
     * @param  string  $value
     * @return list<string>
     */
    private function listOf(string $value): array
    {
        return preg_split('/\s+/', $value, flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }
}

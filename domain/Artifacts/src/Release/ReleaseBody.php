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
        foreach ($element->attribute('id') as $id) {
            $this->trimId($element, $id);
        }

        foreach ($element->attribute('class') as $classes) {
            $this->trimClasses($element, $classes);
        }

        foreach ($element->children as $child) {
            if ($child instanceof StillElement) {
                $this->trim($child);
            }
        }
    }

    /**
     * Takes out the element's id when nothing names it.
     */
    private function trimId(StillElement $element, string $id): void
    {
        if (! $this->named->isId($id)) {
            $element->remove('id');
        }
    }

    /**
     * Leaves the element only the classes something names.
     */
    private function trimClasses(StillElement $element, string $classes): void
    {
        $kept = array_filter($this->listOf($classes), $this->named->isClass(...));

        if ($kept === []) {
            $element->remove('class');
        } else {
            $element->set('class', implode(' ', $kept));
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

        $copy->set('class', ReleaseCss::PLAIN_BLOCKS[$element->name]);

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

            if (strlen($written) > 0) {
                $copy->attributes[$name] = $written;
            }

            return;
        }

        if (! $this->css->keepsValue($value)) {
            return;
        }

        if ($name === 'class') {
            $classes = [...(array) ($copy->attributes[$name] ?? []), $value];

            $copy->attributes[$name] = trim(implode(' ', $classes));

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
        return $element->has('hidden')
            || ($element->has('style') && $this->css->hidesItself($element->attribute('style')->get()));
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

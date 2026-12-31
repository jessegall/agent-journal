<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * Writes elements as text in which `<` stands only where a tag begins, a script's own words aside.
 */
final readonly class MarkupWriter
{
    /**
     * The text of what stands inside the element.
     */
    public function inside(StillElement $root): string
    {
        $written = [];
        $stack = [];

        $this->push($stack, $root);

        while ($stack !== []) {
            $next = array_pop($stack);

            if (is_string($next)) {
                $written[] = $next;

                continue;
            }

            $written[] = $this->opening($next);

            if (! $next->isSvg && in_array($next->name, ScreenList::VOID_ELEMENTS, true)) {
                continue;
            }

            array_push($written, ...$this->keptFirstLine($next));

            $stack[] = '</'.$next->name.'>';

            $this->push($stack, $next);
        }

        return implode($written);
    }

    /**
     * Puts the children on the stack so that the first one comes off first, with their words escaped.
     *
     * @param  list<StillElement|string>  $stack
     * @param  StillElement  $parent
     */
    private function push(array &$stack, StillElement $parent): void
    {
        for ($at = count($parent->children) - 1; $at >= 0; $at--) {
            $child = $parent->children[$at];

            $stack[] = is_string($child) ? $this->words($parent, $child) : $child;
        }
    }

    /**
     * The words inside an element as they are written: a script stays as it is, all else is escaped.
     */
    private function words(StillElement $parent, string $words): string
    {
        if (! $parent->isSvg && $parent->name === 'script') {
            return $words;
        }

        return htmlspecialchars($words, ENT_NOQUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * The opening tag of the element with its attributes.
     */
    private function opening(StillElement $element): string
    {
        $written = '<'.$element->name;

        foreach ($element->attributes as $name => $value) {
            $written .= ' '.$name.'="'.htmlspecialchars($value, ENT_COMPAT | ENT_HTML5, 'UTF-8').'"';
        }

        return $written.'>';
    }

    /**
     * The line a reader drops after the opening tag, written once more when the words begin with an empty one.
     *
     * @param  StillElement  $element
     * @return list<string>
     */
    private function keptFirstLine(StillElement $element): array
    {
        $dropsLine = ! $element->isSvg && ($element->name === 'pre' || $element->name === 'textarea');

        foreach (array_slice($element->children, 0, 1) as $first) {
            if ($dropsLine && is_string($first) && str_starts_with($first, "\n")) {
                return ["\n"];
            }
        }

        return [];
    }
}

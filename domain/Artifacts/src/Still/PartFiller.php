<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use Dom\Element;
use Dom\Node;
use Dom\Text;

/**
 * Puts the file of each `journal-part` where it is asked for.
 */
final readonly class PartFiller
{
    private const string TAG = 'journal-part';

    private const int DEPTH_LIMIT = 5;

    private const int ELEMENT_LIMIT = 50_000;

    private const int BYTE_LIMIT = 5 * 1024 * 1024;

    private const string PLACEHOLDER = '/\{\{\s*([A-Za-z][A-Za-z0-9_-]*)\s*\}\}/';

    public function __construct(private ScreenText $text) {}

    /**
     * Fills the parts inside the body, a part inside a part included; refused when together they grow past the limits.
     *
     * @param  Element  $body
     * @param  array<string, string>  $parts
     * @param  LeftOut  $leftOut
     * @return void
     */
    public function fill(Element $body, array $parts, LeftOut $leftOut): void
    {
        $document = $body->ownerDocument;
        $waiting = [];
        $bodies = [];
        $elements = 0;
        $bytes = 0;

        foreach ($this->placesIn($body) as $place) {
            $waiting[] = [$place, 1];
        }

        for ($at = 0; $at < count($waiting); $at++) {
            [$place, $depth] = $waiting[$at];
            $name = (string) $place->getAttribute('src');

            if (strlen(trim((string) $place->textContent)) > 0 || $place->firstElementChild !== null) {
                $leftOut->add(LeftOutReason::PartContent);
            }

            if ($depth > self::DEPTH_LIMIT) {
                $leftOut->add(LeftOutReason::PartDepth, $name);

                $place->remove();

                continue;
            }

            if (! array_key_exists($name, $parts)) {
                $leftOut->add(LeftOutReason::PartMissing, $name);

                $place->remove();

                continue;
            }

            $bodies[$name] ??= $this->text->body($parts[$name]);

            $bytes += strlen($parts[$name]);
            $elements += $bodies[$name]->getElementsByTagName('*')->length;

            if ($bytes > self::BYTE_LIMIT || $elements > self::ELEMENT_LIMIT) {
                throw new ScreenNotShown(NotShownReason::TooMuchDrawn);
            }

            $holder = $document->createElement('div');

            $child = $bodies[$name]->firstChild;

            while ($child !== null) {
                $holder->appendChild($document->importNode($child, true));

                $child = $child->nextSibling;
            }

            $this->fillWords($holder, $place);

            $this->giveClass($holder, $place);

            foreach ($this->placesIn($holder) as $inner) {
                $waiting[] = [$inner, $depth + 1];
            }

            while ($holder->firstChild !== null) {
                $place->parentNode?->insertBefore($holder->firstChild, $place);
            }

            $place->remove();
        }
    }

    /**
     * The places that ask for a part, in the order they stand.
     *
     * @param  Element  $root
     * @return list<Element>
     */
    private function placesIn(Element $root): array
    {
        $places = [];

        foreach ($root->getElementsByTagName(self::TAG) as $place) {
            $places[] = $place;
        }

        return $places;
    }

    /**
     * Puts the values of the place into the words of the part, each placeholder once and as plain text.
     */
    private function fillWords(Element $holder, Element $place): void
    {
        $values = [];

        foreach ($place->attributes as $attribute) {
            if ($attribute->name !== 'src' && $attribute->name !== 'class') {
                $values[$attribute->name] = $attribute->value;
            }
        }

        $written = 0;

        foreach ($this->wordsIn($holder) as $words) {
            $filled = preg_replace_callback(
                self::PLACEHOLDER,
                static fn (array $found): string => $values[strtolower($found[1])] ?? $found[0],
                $words->data,
            ) ?? $words->data;

            $written += strlen($filled);

            if ($written > self::BYTE_LIMIT) {
                throw new ScreenNotShown(NotShownReason::FileTooLarge);
            }

            $words->data = $filled;
        }
    }

    /**
     * The words inside the node, without those of a style or a script.
     *
     * @param  Node  $root
     * @return list<Text>
     */
    private function wordsIn(Node $root): array
    {
        $words = [];
        $stack = [$root];

        while ($stack !== []) {
            $node = array_pop($stack);

            if ($node instanceof Text) {
                $words[] = $node;

                continue;
            }

            if ($node instanceof Element && ($node->localName === 'style' || $node->localName === 'script')) {
                continue;
            }

            $child = $node->lastChild;

            while ($child !== null) {
                $stack[] = $child;

                $child = $child->previousSibling;
            }
        }

        return $words;
    }

    /**
     * Gives the class of the place to each element at the top of the part, or to a span around words alone.
     */
    private function giveClass(Element $holder, Element $place): void
    {
        $class = trim((string) $place->getAttribute('class'));

        if (strlen($class) === 0) {
            return;
        }

        if ($holder->firstElementChild === null) {
            $span = $holder->ownerDocument->createElement('span');

            while ($holder->firstChild !== null) {
                $span->appendChild($holder->firstChild);
            }

            $holder->appendChild($span);
        }

        $child = $holder->firstElementChild;

        while ($child !== null) {
            $child->setAttribute('class', trim($child->getAttribute('class').' '.$class));

            $child = $child->nextElementSibling;
        }
    }
}

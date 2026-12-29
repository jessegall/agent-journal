<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use Dom\Attr;
use Dom\Element;
use Dom\Node;
use Dom\Text;

/**
 * Builds new elements of what the list lets stay, and leaves the document that was read as it was.
 */
final readonly class ScreenFilter
{
    private const int DEPTH_LIMIT = 200;

    private const string HTML = 'http://www.w3.org/1999/xhtml';

    private const string SVG = 'http://www.w3.org/2000/svg';

    /**
     * The elements and attributes that would fetch or lead somewhere.
     */
    private const array LOADING_ELEMENTS = [
        'link',
        'meta',
        'base',
        'iframe',
        'frame',
        'object',
        'embed',
        'script',
        'noscript',
        'template',
        'image',
        'video',
        'audio',
        'source',
        'track',
        'applet',
        'portal',
    ];

    private const array LEADING_ATTRIBUTES = [
        'href',
        'src',
        'srcset',
        'action',
        'formaction',
        'ping',
        'background',
        'poster',
        'data',
        'xlink:href',
        'srcdoc',
        'manifest',
    ];

    private const string REFERENCE = '/^#[\p{L}\p{N}_][\p{L}\p{N}_.:-]*$/uD';

    public function __construct(private StyleReader $styles, private LeftOut $leftOut) {}

    /**
     * The body with what may stay, and the stylesheets that stood in it in their order.
     *
     * @param  Element  $body
     * @return array{StillElement, list<string>}
     */
    public function filter(Element $body): array
    {
        $root = new StillElement('body');
        $sheets = [];
        $stack = [[$body->firstChild, $root, 1]];

        while ($stack !== []) {
            [$node, $parent, $depth] = array_pop($stack);

            if (! $node instanceof Node) {
                continue;
            }

            $stack[] = [$node->nextSibling, $parent, $depth];

            if ($node instanceof Text) {
                $this->addWords($parent, $node->data);
            }

            if (! $node instanceof Element) {
                continue;
            }

            if ($node->namespaceURI === self::HTML && $node->localName === 'style') {
                $sheets[] = (string) $node->textContent;

                continue;
            }

            $element = $this->elementOf($node);

            if (! $element instanceof StillElement) {
                continue;
            }

            if ($depth > self::DEPTH_LIMIT) {
                throw new ScreenNotShown(NotShownReason::TooDeep);
            }

            $parent->children[] = $element;

            $stack[] = [$node->firstChild, $element, $depth + 1];
        }

        return [$root, $sheets];
    }

    /**
     * @param  StillElement  $parent
     * @param  string  $words
     * @return void
     */
    private function addWords(StillElement $parent, string $words): void
    {
        $plain = implode((array) preg_split(ScreenText::CONTROLS, $words));

        if (strlen($plain) === 0) {
            return;
        }

        $last = count($parent->children) - 1;

        if ($last >= 0 && is_string($parent->children[$last])) {
            $parent->children[$last] .= $plain;

            return;
        }

        $parent->children[] = $plain;
    }

    /**
     * The new element for one that may stay, or false for one that is left out with all it holds.
     */
    private function elementOf(Element $node): StillElement|false
    {
        $name = $node->localName;
        $isSvg = $node->namespaceURI === self::SVG;

        $isListed = match (true) {
            $isSvg => in_array($name, ScreenList::SVG_ELEMENTS, true),
            $node->namespaceURI === self::HTML => in_array($name, ScreenList::HTML_ELEMENTS, true),
            default => false,
        };

        if (! $isListed) {
            $this->noteElement($name);

            return false;
        }

        $type = strtolower($node->getAttribute('type') ?? 'text');

        if (! $isSvg && $name === 'input' && ! in_array($type, ScreenList::FIELD_TYPES, true)) {
            $this->leftOut->add(LeftOutReason::FieldType, $type);

            return false;
        }

        $element = new StillElement($name, $isSvg);

        foreach ($node->attributes as $attribute) {
            $this->keep($element, $attribute);
        }

        if (! $isSvg) {
            $this->holdStill($element, $type);
        }

        return $element;
    }

    /**
     * @param  string  $name
     * @return void
     */
    private function noteElement(string $name): void
    {
        match (true) {
            in_array($name, self::LOADING_ELEMENTS, true) => $this->leftOut->add(LeftOutReason::FromOutside, $name),
            $name === 'img' => $this->leftOut->add(LeftOutReason::Picture),
            default => $this->leftOut->add(LeftOutReason::Unlisted, $name),
        };
    }

    /**
     * Puts the attribute on the element when the list lets it stay there.
     */
    private function keep(StillElement $element, Attr $attribute): void
    {
        $name = $attribute->name;
        $value = implode((array) preg_split(ScreenText::CONTROLS, $attribute->value));

        if ($name === 'xmlns' || str_starts_with($name, 'xmlns:')) {
            return;
        }

        if ($element->isSvg && $element->name === 'use' && $name === 'href') {
            $this->keepReference($element, $value);

            return;
        }

        $isPlain = $attribute->namespaceURI === null && (
            ($name !== 'style' && in_array($name, ScreenList::ATTRIBUTES, true))
            || preg_match(ScreenList::FREE_ATTRIBUTE, $name) === 1
            || ($element->isSvg && in_array($name, ScreenList::SVG_PLAIN_ATTRIBUTES, true))
            || (! $element->isSvg && isset(ScreenList::HTML_ATTRIBUTES[$element->name])
                && in_array($name, ScreenList::HTML_ATTRIBUTES[$element->name], true))
        );

        if ($isPlain) {
            $element->attributes[$name] = $value;

            return;
        }

        $isStyle = $attribute->namespaceURI === null && (
            $name === 'style' || ($element->isSvg && in_array($name, ScreenList::SVG_STYLE_ATTRIBUTES, true))
        );

        if (! $isStyle) {
            $this->noteAttribute($element, $name);

            return;
        }

        $written = $name === 'style' ? $this->styles->declarations($value) : $this->styles->value($name, $value);

        foreach ($written as $css) {
            $element->attributes[$name] = $css;
        }
    }

    /**
     * @param  StillElement  $element
     * @param  string  $value
     * @return void
     */
    private function keepReference(StillElement $element, string $value): void
    {
        if (preg_match(self::REFERENCE, $value) !== 1) {
            $this->leftOut->add(LeftOutReason::UseAddress);

            return;
        }

        $element->attributes['href'] = $value;
    }

    /**
     * @param  StillElement  $element
     * @param  string  $name
     * @return void
     */
    private function noteAttribute(StillElement $element, string $name): void
    {
        match (true) {
            str_starts_with($name, 'on') => $this->leftOut->add(LeftOutReason::Script, $name),
            $name === 'xlink:href' && $element->name === 'use' => $this->leftOut->add(LeftOutReason::UseHref),
            in_array($name, self::LEADING_ATTRIBUTES, true) => $this->leftOut->add(LeftOutReason::FromOutside, $name),
            default => $this->leftOut->add(LeftOutReason::Attribute, $name, $element->name),
        };
    }

    /**
     * Makes a button do nothing and a field be read, not changed.
     */
    private function holdStill(StillElement $element, string $type): void
    {
        if ($element->name === 'button') {
            unset($element->attributes['type']);

            $element->attributes['type'] = 'button';
        }

        $isField = in_array($element->name, ['input', 'textarea', 'select'], true);

        if (! $isField) {
            return;
        }

        unset($element->attributes['readonly'], $element->attributes['disabled']);

        $isSwitchedOff = $element->name === 'select'
            || ($element->name === 'input' && in_array($type, ScreenList::SWITCHED_OFF_TYPES, true));

        if (isset($element->attributes['type'])) {
            $element->attributes['type'] = $type;
        }

        $attribute = $isSwitchedOff ? 'disabled' : 'readonly';

        $element->attributes[$attribute] = $attribute;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Dom\Attr;
use Dom\Element;
use Dom\Node;
use Dom\Text;

/**
 * Builds new elements of what the list and the mode let stay, and leaves the document that was read as it was.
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

    public function __construct(
        private StyleReader $styles,
        private LeftOut $leftOut,
        private ScreenMode $mode = ScreenMode::Still,
    ) {}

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

            if ($this->isPlayedScript($node)) {
                $this->addScript($parent, $node);

                continue;
            }

            foreach ($this->elementOf($node) as $element) {
                if ($depth > self::DEPTH_LIMIT) {
                    throw new ScreenNotShown(NotShownReason::TooDeep);
                }

                $parent->children[] = $element;

                $stack[] = [$node->firstChild, $element, $depth + 1];
            }
        }

        return [$root, $sheets];
    }

    /**
     * Whether the element is a script of a screen that keeps them.
     */
    private function isPlayedScript(Element $node): bool
    {
        return $this->mode->keepsScripts() && $node->namespaceURI === self::HTML && $node->localName === 'script';
    }

    /**
     * Keeps a classic script that stands in the screen itself, as it was written and without its attributes.
     */
    private function addScript(StillElement $parent, Element $node): void
    {
        $code = (string) $node->textContent;
        $type = strtolower(trim((string) $node->getAttribute('type')));

        if ($node->hasAttribute('src')) {
            $this->leftOut->add(LeftOutReason::FromOutside, 'script');

            return;
        }

        $isOtherType = strlen($type) > 0 && ! in_array($type, ScreenList::SCRIPT_TYPES, true);

        if ($isOtherType || preg_match(ScreenList::SCRIPT_BREAKERS, $code) === 1) {
            $this->leftOut->add(LeftOutReason::Script, 'script');

            return;
        }

        $script = new StillElement('script');

        $script->children = [$code];

        $parent->children[] = $script;
    }

    /**
     * Adds the words to the element, without control characters.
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
     * The new element for one that may stay; none for one that is left out with all it holds.
     *
     * @param  Element  $node
     * @return Option<StillElement>
     */
    private function elementOf(Element $node): Option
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

            return new None();
        }

        $type = strtolower($node->getAttribute('type') ?? 'text');

        if (! $isSvg && $name === 'input' && ! in_array($type, ScreenList::FIELD_TYPES, true)) {
            $this->leftOut->add(LeftOutReason::FieldType, $type);

            return new None();
        }

        $element = new StillElement($name, $isSvg);

        foreach ($node->attributes as $attribute) {
            $this->keep($element, $attribute);
        }

        if (! $isSvg) {
            $this->holdStill($element, $type);
        }

        return new Some($element);
    }

    /**
     * Notes why the element is left out.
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

        $runsScript = $attribute->namespaceURI === null && preg_match(ScreenList::EVENT_ATTRIBUTE, $name) === 1;

        if ($runsScript && $this->mode->keepsScripts()) {
            $element->attributes[$name] = $value;

            return;
        }

        if ($element->isSvg && $element->name === 'use' && $name === 'href') {
            $this->keepReference($element, $value);

            return;
        }

        if ($this->leadsToAScreen($element, $name, $value)) {
            $this->nameScreen($element, $value);

            return;
        }

        if ($this->leadsToAnArtifact($element, $name, $value)) {
            $this->nameArtifact($element, $value);

            return;
        }

        if ($this->leadsToAPlace($element, $name, $value)) {
            $element->set('href', $value);

            return;
        }

        if ($name === ScreenList::ARTIFACT_NAME && ! $this->mode->namesArtifacts()) {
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

        $written = $this->writtenValue($name, $value);

        foreach ($written as $css) {
            $element->attributes[$name] = $css;
        }
    }

    /**
     * Whether the attribute is a link of a playing screen to a place in that screen.
     */
    private function leadsToAPlace(StillElement $element, string $name, string $value): bool
    {
        return $this->mode->keepsScripts() && $element->name === 'a' && $name === 'href'
            && preg_match(self::REFERENCE, $value) === 1;
    }

    /**
     * Whether the attribute is a link to another screen of the design.
     */
    private function leadsToAScreen(StillElement $element, string $name, string $value): bool
    {
        return $element->name === 'a' && $name === 'href' && str_starts_with($value, ScreenList::SCREEN_LINK);
    }

    /**
     * Has a playing screen name the screen the link leads to; a still one keeps nothing of it.
     */
    private function nameScreen(StillElement $element, string $link): void
    {
        if (! $this->mode->keepsScripts()) {
            return;
        }

        $element->set('data-screen', substr($link, strlen(ScreenList::SCREEN_LINK)));
    }

    /**
     * Whether the attribute is a link to another artifact.
     */
    private function leadsToAnArtifact(StillElement $element, string $name, string $value): bool
    {
        return $element->name === 'a' && $name === 'href' && str_starts_with($value, ScreenList::ARTIFACT_LINK);
    }

    /**
     * Has a playing screen name the artifact the link leads to; a still one keeps nothing of it.
     */
    private function nameArtifact(StillElement $element, string $link): void
    {
        if (! $this->mode->namesArtifacts()) {
            return;
        }

        $element->set(ScreenList::ARTIFACT_NAME, substr($link, strlen(ScreenList::ARTIFACT_LINK)));
    }

    /**
     * Keeps a reference within the screen; notes any other address as left out.
     */
    private function keepReference(StillElement $element, string $value): void
    {
        if (preg_match(self::REFERENCE, $value) !== 1) {
            $this->leftOut->add(LeftOutReason::UseAddress);

            return;
        }

        $element->set('href', $value);
    }

    /**
     * Notes why the attribute is left out.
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
            $element->remove('type');

            $element->set('type', 'button');
        }

        $isField = in_array($element->name, ['input', 'textarea', 'select'], true);

        if (! $isField || ! $this->mode->holdsFields()) {
            return;
        }

        $element->remove('readonly', 'disabled');

        $isSwitchedOff = $element->name === 'select'
            || ($element->name === 'input' && in_array($type, ScreenList::SWITCHED_OFF_TYPES, true));

        if ($element->has('type')) {
            $element->set('type', $type);
        }

        $attribute = $isSwitchedOff ? 'disabled' : 'readonly';

        $element->attributes[$attribute] = $attribute;
    }

    /**
     * The value of the attribute as it is kept.
     *
     * @param  string  $name
     * @param  string  $value
     * @return list<string>
     */
    private function writtenValue(string $name, string $value): array
    {
        if ($name === 'style') {
            return $this->styles->declarations($value);
        }

        return $this->styles->value($name, $value);
    }
}

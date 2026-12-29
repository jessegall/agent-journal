<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * Reads CSS by the pieces of the standard and writes anew what the list lets stay.
 */
final readonly class StyleReader
{
    private const string PREFIX = '/^-(?:webkit|moz|ms|o)-/';

    private const string SHAPE = '/^#[A-Za-z0-9_.:\-\x80-\xFF]+$/D';

    /**
     * @var array<string, string>
     */
    private array $fontAddresses;

    /**
     * @param  LeftOut  $leftOut
     * @param  array<string, string>  $fonts  the bytes of each font by its name
     * @param  bool  $isFinished  whether the CSS is that of a finished file, which holds its fonts itself
     * @param  FirstValues  $first
     * @param  CssTokenizer  $tokenizer
     * @param  CssWriter  $writer
     */
    public function __construct(
        private LeftOut $leftOut,
        array $fonts = [],
        private bool $isFinished = false,
        private FirstValues $first = new FirstValues(),
        private CssTokenizer $tokenizer = new CssTokenizer(),
        private CssWriter $writer = new CssWriter(),
    ) {
        $addresses = [];

        foreach ($fonts as $name => $bytes) {
            $addresses[$name] = ScreenList::FONT_ADDRESS.base64_encode($bytes);
        }

        $this->fontAddresses = $addresses;
    }

    /**
     * @param  string  $css
     * @return string
     */
    public function stylesheet(string $css): string
    {
        return $this->block($this->tokenizer->pieces($css), isTopLevel: true);
    }

    /**
     * The rule that gives each registered property of the stylesheets read so far its first value, on the root.
     *
     * @return list<string>
     */
    public function firstValues(): array
    {
        return $this->first->rule();
    }

    /**
     * The declarations of a `style` attribute that stay, or none.
     *
     * @param  string  $css
     * @return list<string>
     */
    public function declarations(string $css): array
    {
        $written = [];

        foreach ($this->split($this->tokenizer->pieces($css)) as $part) {
            array_push($written, ...$this->declaration($part, isAttribute: true));
        }

        if ($written === []) {
            return [];
        }

        return [implode(';', $written)];
    }

    /**
     * The value of an attribute of SVG that holds CSS, or none when it may not stay.
     *
     * @param  string  $attribute
     * @param  string  $css
     * @return list<string>
     */
    public function value(string $attribute, string $css): array
    {
        $pieces = $this->trimmed($this->tokenizer->pieces($css));

        if ($this->mayStay($attribute, $pieces, isAttribute: true, isFontSource: false)) {
            return [$this->writer->write($pieces)];
        }

        return [];
    }

    /**
     * The pieces cut at each semicolon.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<list<CssPiece>>
     */
    private function split(array $pieces): array
    {
        $parts = [[]];

        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Semicolon) {
                $parts[] = [];

                continue;
            }

            $parts[count($parts) - 1][] = $piece;
        }

        return $parts;
    }

    /**
     * The rules and declarations of a stylesheet or a block.
     *
     * @param  list<CssPiece>  $pieces
     * @param  bool  $isTopLevel
     * @param  bool  $isFontFace
     * @return string
     */
    private function block(array $pieces, bool $isTopLevel = false, bool $isFontFace = false): string
    {
        $written = [];
        $declarations = [];
        $item = [];

        foreach ($pieces as $piece) {
            $first = $item[0] ?? $piece;

            if ($item === [] && ($piece->isSpace() || $piece->type === CssType::Semicolon)) {
                continue;
            }

            $isAtRule = $first->type === CssType::AtKeyword;

            if ($piece->type === CssType::Semicolon && ($isAtRule || ! $isTopLevel)) {
                if ($isAtRule) {
                    array_push($written, ...$this->atRule($item));
                } else {
                    array_push($declarations, ...$this->declaration($item, isFontFace: $isFontFace));
                }

                $item = [];

                continue;
            }

            if ($piece->type === CssType::Curly && ($isAtRule || $isTopLevel || ! $this->isCustom($item))) {
                $rule = $isAtRule ? $this->atRule($item, $piece) : $this->styleRule($item, $piece);

                array_push($written, ...$this->joined($declarations), ...$rule);

                $declarations = [];
                $item = [];

                continue;
            }

            $item[] = $piece;
        }

        if ($item !== [] && $item[0]->type === CssType::AtKeyword) {
            array_push($written, ...$this->atRule($item));
        } elseif ($item !== [] && ! $isTopLevel) {
            array_push($declarations, ...$this->declaration($item, isFontFace: $isFontFace));
        }

        array_push($written, ...$this->joined($declarations, isLast: true));

        return implode($written);
    }

    /**
     * The declarations that stayed, each with its semicolon except the last one of a block, or none.
     *
     * @param  list<string>  $declarations
     * @param  bool  $isLast
     * @return list<string>
     */
    private function joined(array $declarations, bool $isLast = false): array
    {
        if ($declarations === []) {
            return [];
        }

        $joined = implode(';', $declarations);

        if ($isLast) {
            return [$joined];
        }

        return [$joined.';'];
    }

    /**
     * Whether what is read so far is a custom property, whose value may hold a block.
     *
     * @param  list<CssPiece>  $item
     * @return bool
     */
    private function isCustom(array $item): bool
    {
        $words = array_values(array_filter($item, static fn (CssPiece $piece): bool => $piece->isWord()));

        return ($words[0] ?? new CssPiece(CssType::Outside))->type === CssType::Ident
            && str_starts_with($words[0]->value, '--')
            && ($words[1] ?? new CssPiece(CssType::Outside))->type === CssType::Colon;
    }

    /**
     * A rule that starts with `@`, with its block when it has one.
     *
     * @param  list<CssPiece>  $item
     * @param  CssPiece  ...$blocks
     * @return list<string> none when it may not stay
     */
    private function atRule(array $item, CssPiece ...$blocks): array
    {
        $name = strtolower($item[0]->value);
        $prelude = $this->trimmed(array_slice($item, 1));

        if ($name === 'charset') {
            return [];
        }

        if ($name === 'property' && $blocks !== []) {
            $this->keepFirstValue($prelude, $blocks[0]);

            return [];
        }

        if (! in_array($name, ScreenList::CSS_RULES, true)) {
            $this->noteRule($name, $prelude);

            return [];
        }

        if (! $this->mayStay('@'.$name, $prelude, isAttribute: false, isFontSource: false)) {
            return [];
        }

        $flipped = $this->flipped($prelude);
        $words = ['@'.$name];

        if ($flipped !== []) {
            $words[] = $this->writer->write($flipped);
        }

        $head = implode(' ', $words);

        if ($blocks === []) {
            if ($name === 'layer') {
                return [$head.';'];
            }

            return [];
        }

        return [$head.'{'.$this->block($blocks[0]->inside, isFontFace: $name === 'font-face').'}'];
    }

    /**
     * Keeps the first value a `@property` rule names, when it may stay.
     *
     * @param  list<CssPiece>  $prelude
     * @param  CssPiece  $block
     */
    private function keepFirstValue(array $prelude, CssPiece $block): void
    {
        $property = $this->writer->write($prelude);

        if (! str_starts_with($property, '--')) {
            return;
        }

        foreach ($this->split($block->inside) as $part) {
            $declaration = $this->trimmed($part);

            if ($declaration === [] || strtolower($declaration[0]->value) !== 'initial-value') {
                continue;
            }

            foreach ($this->declaration($declaration) as $written) {
                $this->first->set($property, substr($written, strpos($written, ':') + 1));
            }
        }
    }

    /**
     * @param  string  $name
     * @param  list<CssPiece>  $prelude
     * @return void
     */
    private function noteRule(string $name, array $prelude): void
    {
        foreach ($prelude as $piece) {
            $address = $piece->inside[0] ?? $piece;

            if ($piece->type === CssType::Url || $piece->type === CssType::Text) {
                $this->leftOut->address($piece->value);
            } elseif ($piece->type === CssType::Function && $address->type === CssType::Text) {
                $this->leftOut->address($address->value);
            }
        }

        $this->leftOut->add(LeftOutReason::FromOutside, '@'.$name);
    }

    /**
     * @param  list<CssPiece>  $item
     * @param  CssPiece  $block
     * @return list<string> none when it may not stay
     */
    private function styleRule(array $item, CssPiece $block): array
    {
        $selector = $this->trimmed($item);

        if ($selector === [] || ! $this->mayStay('selector', $selector, isAttribute: false, isFontSource: false)) {
            return [];
        }

        return [$this->writer->write($selector).'{'.$this->block($block->inside).'}'];
    }

    /**
     * One declaration written anew, or nothing when it may not stay.
     *
     * @param  list<CssPiece>  $item
     * @param  bool  $isAttribute
     * @param  bool  $isFontFace
     * @return list<string> none when it may not stay
     */
    private function declaration(array $item, bool $isAttribute = false, bool $isFontFace = false): array
    {
        $pieces = $this->trimmed($item);

        if ($pieces === []) {
            return [];
        }

        $name = $pieces[0];
        $rest = $this->trimmed(array_slice($pieces, 1));

        if ($name->type !== CssType::Ident || $rest === [] || $rest[0]->type !== CssType::Colon) {
            $this->leftOut->add(LeftOutReason::StyleUnreadable);

            return [];
        }

        $property = strtolower($name->value);
        $value = $this->trimmed(array_slice($rest, 1));
        $bare = $this->bare($property);

        if (in_array($bare, ScreenList::CSS_PROPERTIES_LEFT_OUT, true)) {
            $this->leftOut->add(LeftOutReason::StyleProperty, $property);

            return [];
        }

        if (! $this->mayStay($property, $value, $isAttribute, $isFontFace && $property === 'src')) {
            return [];
        }

        return [$this->writer->write([$name]).':'.$this->writer->write($value)];
    }

    /**
     * The property without the prefix of one browser.
     */
    private function bare(string $property): string
    {
        return implode((array) preg_split(self::PREFIX, $property));
    }

    /**
     * Whether nothing in the pieces takes an address or cannot be read; addresses that stay are written as one piece.
     *
     * @param  string  $property
     * @param  list<CssPiece>  $pieces
     * @param  bool  $isAttribute
     * @param  bool  $isFontSource
     * @return bool
     */
    private function mayStay(string $property, array $pieces, bool $isAttribute, bool $isFontSource): bool
    {
        $bare = $this->bare(strtolower($property));
        $isRepeating = in_array($bare, ScreenList::CSS_REPEATING_PROPERTIES, true);
        $stack = $pieces;

        while ($stack !== []) {
            $piece = array_pop($stack);
            $function = strtolower($piece->value);

            if ($piece->type === CssType::Function && $function === 'url') {
                if (! $this->keepsAddress($piece, $isFontSource, $isRepeating && ! $isAttribute, $property)) {
                    return false;
                }

                continue;
            }

            if ($piece->type === CssType::Url) {
                if (! $this->keepsAddress($piece, $isFontSource, $isRepeating && ! $isAttribute, $property)) {
                    return false;
                }

                continue;
            }

            if ($piece->type === CssType::Function && ! in_array($function, ScreenList::CSS_FUNCTIONS, true)) {
                $this->leftOut->add(LeftOutReason::StyleFunction, $function);

                return false;
            }

            if ($isRepeating && $piece->type === CssType::Function && in_array($function, ['var', 'env', 'attr'], true)) {
                $this->leftOut->add(LeftOutReason::ShapeFunction, $property, $function);

                return false;
            }

            $isBroken = in_array($piece->type, [CssType::BadText, CssType::BadUrl, CssType::Close], true)
                || $piece->isDelim('\\');

            if ($isBroken) {
                $this->leftOut->add(LeftOutReason::StyleUnreadable);

                return false;
            }

            array_push($stack, ...$piece->inside);
        }

        return true;
    }

    /**
     * Whether the address names a shape of the screen or a font of the version, and writes it as one `url`.
     */
    private function keepsAddress(CssPiece $piece, bool $isFontSource, bool $isHidden, string $property): bool
    {
        if ($piece->type === CssType::Function) {
            $words = array_values(array_filter($piece->inside, static fn (CssPiece $inner): bool => $inner->isWord()));

            if (count($words) !== 1 || $words[0]->type !== CssType::Text) {
                $this->leftOut->add(LeftOutReason::StyleAddress);

                return false;
            }

            $address = $words[0]->value;
        } else {
            $address = $piece->value;
        }

        if ($isFontSource) {
            foreach ($this->fontAddressOf($address) as $font) {
                $piece->becomeUrl($font);

                return true;
            }
        } elseif (preg_match(self::SHAPE, $address) === 1) {
            if ($isHidden) {
                $this->leftOut->add(LeftOutReason::ShapeInSheet, $property);

                return false;
            }

            $piece->becomeUrl($address);

            return true;
        }

        $this->leftOut->address($address);

        return false;
    }

    /**
     * The address a font of this version is written with, or none when the address is no such font.
     *
     * @param  string  $address
     * @return list<string>
     */
    private function fontAddressOf(string $address): array
    {
        if ($this->isFinished) {
            return array_slice(array_values(array_intersect($this->fontAddresses, [$address])), 0, 1);
        }

        return array_values(array_intersect_key($this->fontAddresses, [$address => true]));
    }

    /**
     * Turns each comparison with `<=` around, as a space would break it.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function flipped(array $pieces): array
    {
        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Paren) {
                $piece->inside = $this->flippedRange($piece->inside);
            }

            if ($piece->inside !== [] && $piece->type !== CssType::Paren) {
                $piece->inside = $this->flipped($piece->inside);
            }
        }

        return $pieces;
    }

    /**
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function flippedRange(array $pieces): array
    {
        $sides = [[]];
        $marks = [];
        $holdsBoth = false;

        for ($at = 0; $at < count($pieces); $at++) {
            $piece = $pieces[$at];

            if ($piece->type === CssType::Paren || $piece->type === CssType::Function) {
                $piece->inside = $this->flippedRange($piece->inside);
            }

            if (! $piece->isDelim('<') && ! $piece->isDelim('>')) {
                $sides[count($sides) - 1][] = $piece;

                continue;
            }

            $orEqual = isset($pieces[$at + 1]) && $pieces[$at + 1]->isDelim('=');
            $holdsBoth = $holdsBoth || ($orEqual && $piece->value === '<');

            $marks[] = [$piece->value, $orEqual];

            $sides[] = [];

            $at += $orEqual ? 1 : 0;
        }

        if (! $holdsBoth) {
            return $pieces;
        }

        $turned = [];

        for ($at = count($sides) - 1; $at > 0; $at--) {
            array_push($turned, ...$this->trimmed($sides[$at]));

            [$mark, $orEqual] = $marks[$at - 1];

            $turned[] = new CssPiece(CssType::Whitespace);

            $opposite = $mark === '<' ? '>' : '<';

            $turned[] = new CssPiece(CssType::Delim, $opposite);

            if ($orEqual) {
                $turned[] = new CssPiece(CssType::Delim, '=');
            }

            $turned[] = new CssPiece(CssType::Whitespace);
        }

        array_push($turned, ...$this->trimmed($sides[0]));

        return $turned;
    }

    /**
     * The pieces without the space and comments around them.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function trimmed(array $pieces): array
    {
        $first = 0;
        $end = count($pieces);

        while ($first < count($pieces) && $pieces[$first]->isSpace()) {
            $first++;
        }

        while ($end > $first && $pieces[$end - 1]->isSpace()) {
            $end--;
        }

        return array_slice($pieces, $first, $end - $first);
    }
}

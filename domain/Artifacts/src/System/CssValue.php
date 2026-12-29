<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use Domain\Artifacts\Still\CssPiece;
use Domain\Artifacts\Still\CssTokenizer;
use Domain\Artifacts\Still\CssType;
use Domain\Artifacts\Still\ScreenNotShown;

/**
 * Whether a value of a design system is one of CSS and no words: a colour, a number with its unit, a list of fonts,
 * a shadow or an easing.
 */
final readonly class CssValue
{
    private const string UNIT = '/\A(%|px|r?em|r?lh|ex|ch|[dsl]?v[wh]|vmin|vmax|pt|pc|cm|mm|in|q|ms|s|deg|g?rad|turn|fr'
        .'|cq[whib]|cqmin|cqmax|x|dp(i|px))?\z/i';

    private const string HEX = '/\A([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})\z/i';

    private const string VARIABLE = '/\A--[A-Za-z0-9_-]{1,48}\z/';

    private const string LONE_WORD = '/\A-?[A-Za-z][A-Za-z0-9-]{0,23}\z/';

    /**
     * A word of the name of a font, which begins as a name does.
     */
    private const string NAME_WORD = '/\A(-[A-Za-z][A-Za-z-]{0,23}|[A-Z0-9][A-Za-z0-9_-]{0,23})\z/';

    private const array GENERIC_FAMILIES = [
        'serif',
        'sans-serif',
        'monospace',
        'cursive',
        'fantasy',
        'system-ui',
        'ui-serif',
        'ui-sans-serif',
        'ui-monospace',
        'ui-rounded',
        'emoji',
        'math',
        'fangsong',
    ];

    private const array FUNCTIONS = [
        'rgb',
        'rgba',
        'hsl',
        'hsla',
        'hwb',
        'lab',
        'lch',
        'oklab',
        'oklch',
        'color',
        'color-mix',
        'light-dark',
        'var',
        'env',
        'calc',
        'clamp',
        'min',
        'max',
        'cubic-bezier',
        'steps',
        'linear',
        'linear-gradient',
        'radial-gradient',
        'conic-gradient',
        'repeating-linear-gradient',
        'repeating-radial-gradient',
        'repeating-conic-gradient',
    ];

    private const array KEYWORDS = [
        'inset',
        'none',
        'solid',
        'dashed',
        'dotted',
        'double',
        'transparent',
        'currentcolor',
        'inherit',
        'initial',
        'unset',
        'auto',
        'normal',
        'bold',
        'italic',
        'ease',
        'ease-in',
        'ease-out',
        'ease-in-out',
        'linear',
        'step-start',
        'step-end',
        'to',
        'top',
        'bottom',
        'left',
        'right',
        'at',
        'circle',
        'ellipse',
        'center',
        'in',
        'srgb',
        'oklab',
        'oklch',
        'lab',
        'lch',
        'hsl',
        'display-p3',
        'from',
        'black',
        'white',
        'red',
        'green',
        'blue',
        'yellow',
        'orange',
        'purple',
        'pink',
        'gray',
        'grey',
        'silver',
        'navy',
        'teal',
        'olive',
        'maroon',
        'lime',
    ];

    private const int NAME_LIMIT = 16;

    private const int NAME_WORD_LIMIT = 4;

    public function __construct(private CssTokenizer $tokenizer = new CssTokenizer()) {}

    /**
     * Whether the text holds nothing but such a value.
     */
    public function is(string $value): bool
    {
        try {
            $pieces = $this->words($this->tokenizer->pieces($value));
        } catch (ScreenNotShown) {
            return false;
        }

        if ($pieces === []) {
            return false;
        }

        if (count($pieces) === 1 && $pieces[0]->type === CssType::Ident) {
            return preg_match(self::LONE_WORD, $pieces[0]->value) === 1;
        }

        return $this->isFontList($this->itemsOf($pieces)) || $this->areComponents($pieces);
    }

    /**
     * The pieces without space between them.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function words(array $pieces): array
    {
        return array_values(array_filter($pieces, static fn (CssPiece $piece): bool => $piece->isWord()));
    }

    /**
     * The pieces cut at each comma.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<list<CssPiece>>
     */
    private function itemsOf(array $pieces): array
    {
        $items = [[]];

        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Comma) {
                $items[] = [];

                continue;
            }

            $items[count($items) - 1][] = $piece;
        }

        return $items;
    }

    /**
     * @param  list<list<CssPiece>>  $items
     * @return bool
     */
    private function isFontList(array $items): bool
    {
        return count($items) <= self::NAME_LIMIT && array_all($items, $this->isFontName(...));
    }

    /**
     * @param  list<CssPiece>  $item
     * @return bool
     */
    private function isFontName(array $item): bool
    {
        if (count($item) === 1 && $item[0]->type === CssType::Ident) {
            if (in_array($item[0]->value, self::GENERIC_FAMILIES, true)) {
                return true;
            }
        }

        if (count($item) === 1 && $item[0]->type === CssType::Text) {
            $words = explode(' ', $item[0]->value);
        } elseif (array_all($item, static fn (CssPiece $piece): bool => $piece->type === CssType::Ident)) {
            $words = array_map(static fn (CssPiece $piece): string => $piece->value, $item);
        } else {
            return false;
        }

        return $words !== []
            && count($words) <= self::NAME_WORD_LIMIT
            && array_all($words, static fn (string $word): bool => preg_match(self::NAME_WORD, $word) === 1);
    }

    /**
     * Whether every piece, and every piece inside a function, is part of a value.
     *
     * @param  list<CssPiece>  $pieces
     * @param  bool  $isInside
     * @return bool
     */
    private function areComponents(array $pieces, bool $isInside = false): bool
    {
        foreach ($pieces as $piece) {
            $isPart = match ($piece->type) {
                CssType::Number => preg_match(self::UNIT, $piece->unit) === 1,
                CssType::Hash => preg_match(self::HEX, $piece->value) === 1,
                CssType::Ident => in_array(strtolower($piece->value), self::KEYWORDS, true)
                    || ($isInside && preg_match(self::VARIABLE, $piece->value) === 1),
                CssType::Function => in_array(strtolower($piece->value), self::FUNCTIONS, true)
                    && $this->areComponents($this->words($piece->inside), isInside: true),
                CssType::Paren => $isInside && $this->areComponents($this->words($piece->inside), isInside: true),
                CssType::Comma => true,
                CssType::Delim => $piece->value === '/' || ($isInside && str_contains('+-*', $piece->value)),
                default => false,
            };

            if (! $isPart) {
                return false;
            }
        }

        return true;
    }
}

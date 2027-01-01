<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\Some;

/**
 * Reads CSS by the pieces of the standard into a tree of them, closing what is still open at the end.
 */
final class CssTokenizer
{
    private const int DEPTH_LIMIT = 32;

    /**
     * The most pieces one text is read in, so it never takes more than a part of the memory PHP has.
     */
    public const int PIECE_LIMIT = 500_000;

    private const string NAME = '/\G[A-Za-z0-9_\-\x80-\xFF]+/';

    private const string NUMBER = '/\G[+-]?(?:\d+\.\d+|\.\d+|\d+)(?:[eE][+-]?\d+)?/';

    private const string SPACES = " \t\n";

    private int $at = 0;

    private int $length = 0;

    private string $css;

    /**
     * The pieces of the CSS; refused when it has too many or blocks stand too deep inside each other.
     *
     * @param  string  $css
     * @return list<CssPiece>
     */
    public function pieces(string $css): array
    {
        $this->css = str_replace(["\r\n", "\r", "\f", "\0"], ["\n", "\n", "\n", "\u{FFFD}"], $css);
        $this->length = strlen($this->css);
        $this->at = 0;

        $root = new CssPiece(CssType::Outside);
        $open = [$root];
        $closers = [];
        $count = 0;

        while ($this->at < $this->length) {
            if (++$count > self::PIECE_LIMIT) {
                throw new ScreenNotShown(NotShownReason::TooManyPieces);
            }

            $piece = $this->next();
            $holder = $open[count($open) - 1];

            if ($piece->type === CssType::Close && array_slice($closers, -1) === [$piece->value]) {
                array_pop($open);
                array_pop($closers);

                continue;
            }

            $holder->inside[] = $piece;

            $closes = match ($piece->type) {
                CssType::Function, CssType::Paren => [')'],
                CssType::Square => [']'],
                CssType::Curly => ['}'],
                default => [],
            };

            foreach ($closes as $closer) {
                if (count($open) > self::DEPTH_LIMIT) {
                    throw new ScreenNotShown(NotShownReason::TooDeep);
                }

                $open[] = $piece;

                $closers[] = $closer;
            }
        }

        return $root->inside;
    }

    /**
     * The piece that starts here.
     */
    private function next(): CssPiece
    {
        $character = $this->css[$this->at];

        if (str_contains(self::SPACES, $character)) {
            $this->at += strspn($this->css, self::SPACES, $this->at);

            return new CssPiece(CssType::Whitespace);
        }

        if ($character === '/' && $this->peek(1) === '*') {
            $end = strpos($this->css, '*/', $this->at + 2);

            $this->at = $end === false ? $this->length : $end + 2;

            return new CssPiece(CssType::Comment);
        }

        if ($character === '"' || $character === "'") {
            return $this->string($character);
        }

        if ($this->startsNumber()) {
            return $this->number();
        }

        if (substr_compare($this->css, '<!--', $this->at, 4) === 0 || substr_compare($this->css, '-->', $this->at, 3) === 0) {
            $this->at += $character === '<' ? 4 : 3;

            return new CssPiece(CssType::Comment);
        }

        if ($this->startsName($this->at)) {
            return $this->identLike();
        }

        $this->at++;

        if ($character === '@' && $this->startsName($this->at)) {
            return new CssPiece(CssType::AtKeyword, $this->name());
        }

        if ($character === '#' && ($this->isNameByte($this->at) || $this->startsEscape($this->at))) {
            $isId = $this->startsName($this->at);

            return new CssPiece(CssType::Hash, $this->name(), isId: $isId);
        }

        return match ($character) {
            '(' => new CssPiece(CssType::Paren),
            '[' => new CssPiece(CssType::Square),
            '{' => new CssPiece(CssType::Curly),
            ')', ']', '}' => new CssPiece(CssType::Close, $character),
            ':' => new CssPiece(CssType::Colon),
            ';' => new CssPiece(CssType::Semicolon),
            ',' => new CssPiece(CssType::Comma),
            default => new CssPiece(CssType::Delim, $character),
        };
    }

    /**
     * The string piece closed by the quote.
     */
    private function string(string $quote): CssPiece
    {
        $value = [];

        $this->at++;

        while ($this->at < $this->length) {
            $plain = strcspn($this->css, $quote."\\\n", $this->at);

            $value[] = substr($this->css, $this->at, $plain);

            $this->at += $plain;

            if ($this->at >= $this->length) {
                break;
            }

            $character = $this->css[$this->at];

            if ($character === $quote) {
                $this->at++;

                break;
            }

            if ($character === "\n") {
                return new CssPiece(CssType::BadText);
            }

            if ($this->peek(1) === "\n") {
                $this->at += 2;

                continue;
            }

            $value[] = $this->escaped();
        }

        return new CssPiece(CssType::Text, implode($value));
    }

    /**
     * The number, percentage or dimension that starts here.
     */
    private function number(): CssPiece
    {
        preg_match(self::NUMBER, $this->css, $found, 0, $this->at);

        $digits = implode(array_slice($found, 0, 1));

        $this->at += strlen($digits);

        if ($this->peek(0) === '%') {
            $this->at++;

            return new CssPiece(CssType::Number, $digits, unit: new Some('%'));
        }

        if ($this->startsName($this->at)) {
            return new CssPiece(CssType::Number, $digits, unit: new Some($this->name()));
        }

        return new CssPiece(CssType::Number, $digits);
    }

    /**
     * The identifier, function or address that starts here.
     */
    private function identLike(): CssPiece
    {
        $name = $this->name();

        if ($this->peek(0) !== '(') {
            return new CssPiece(CssType::Ident, $name);
        }

        $this->at++;

        if (strtolower($name) !== 'url') {
            return new CssPiece(CssType::Function, $name);
        }

        $after = $this->at + strspn($this->css, self::SPACES, $this->at);
        $quote = substr($this->css, $after, 1);

        if ($quote === '"' || $quote === "'") {
            return new CssPiece(CssType::Function, $name);
        }

        return $this->url();
    }

    /**
     * An address without quotes, after `url(`.
     */
    private function url(): CssPiece
    {
        $value = [];

        $this->at += strspn($this->css, self::SPACES, $this->at);

        while ($this->at < $this->length) {
            $plain = strcspn($this->css, ")\\\"'( \t\n", $this->at);

            $value[] = substr($this->css, $this->at, $plain);

            $this->at += $plain;

            if ($this->at >= $this->length) {
                break;
            }

            $character = $this->css[$this->at];

            if ($character === ')') {
                $this->at++;

                break;
            }

            if (str_contains(self::SPACES, $character)) {
                $this->at += strspn($this->css, self::SPACES, $this->at);

                if ($this->at >= $this->length || $this->css[$this->at] === ')') {
                    $this->at++;

                    break;
                }

                return $this->badUrl();
            }

            if ($character !== '\\' || ! $this->startsEscape($this->at)) {
                return $this->badUrl();
            }

            $value[] = $this->escaped();
        }

        return new CssPiece(CssType::Url, implode($value));
    }

    /**
     * Passes over the rest of a broken address.
     */
    private function badUrl(): CssPiece
    {
        while ($this->at < $this->length && $this->css[$this->at] !== ')') {
            $this->at += $this->startsEscape($this->at) ? 2 : 1;
        }

        $this->at++;

        return new CssPiece(CssType::BadUrl);
    }

    /**
     * The name that starts here, with its escapes resolved.
     */
    private function name(): string
    {
        $name = [];

        while ($this->at < $this->length) {
            if (preg_match(self::NAME, $this->css, $found, 0, $this->at) === 1) {
                $name[] = $found[0];

                $this->at += strlen($found[0]);

                continue;
            }

            if (! $this->startsEscape($this->at)) {
                break;
            }

            $name[] = $this->escaped();
        }

        return implode($name);
    }

    /**
     * The character an escape stands for, from its backslash on.
     */
    private function escaped(): string
    {
        $this->at++;

        if ($this->at >= $this->length) {
            return "\u{FFFD}";
        }

        $digits = strspn($this->css, '0123456789abcdefABCDEF', $this->at, min(6, $this->length - $this->at));

        if ($digits === 0) {
            $lead = ord($this->css[$this->at]);

            $bytes = match (true) {
                $lead >= 0xF0 => 4,
                $lead >= 0xE0 => 3,
                $lead >= 0xC0 => 2,
                default => 1,
            };

            $character = substr($this->css, $this->at, $bytes);

            $this->at += strlen($character);

            return $character;
        }

        $code = (int) hexdec(substr($this->css, $this->at, $digits));

        $this->at += $digits;

        if ($this->at < $this->length && str_contains(self::SPACES, $this->css[$this->at])) {
            $this->at++;
        }

        $isCharacter = $code > 0 && $code <= 0x10FFFF && ($code < 0xD800 || $code > 0xDFFF);

        if ($isCharacter) {
            return Utf8::character($code);
        }

        return "\u{FFFD}";
    }

    /**
     * Whether a number starts here.
     */
    private function startsNumber(): bool
    {
        return preg_match(self::NUMBER, $this->css, $found, 0, $this->at) === 1;
    }

    /**
     * Whether a name starts at the place.
     */
    private function startsName(int $at): bool
    {
        $first = substr($this->css, $at, 1);

        if ($first === '-') {
            $second = substr($this->css, $at + 1, 1);

            return $second === '-' || $this->isNameStart($second) || $this->startsEscape($at + 1);
        }

        return $this->isNameStart($first) || $this->startsEscape($at);
    }

    /**
     * Whether a name can start with the character.
     */
    private function isNameStart(string $character): bool
    {
        return preg_match('/^[A-Za-z_\x80-\xFF]/', $character) === 1;
    }

    /**
     * Whether the byte at the place can be part of a name.
     */
    private function isNameByte(int $at): bool
    {
        return preg_match(self::NAME, $this->css, $found, 0, $at) === 1;
    }

    /**
     * Whether an escape starts at the place.
     */
    private function startsEscape(int $at): bool
    {
        return substr($this->css, $at, 1) === '\\' && substr($this->css, $at + 1, 1) !== "\n";
    }

    /**
     * The byte this far ahead; empty past the end.
     */
    private function peek(int $ahead): string
    {
        return substr($this->css, $this->at + $ahead, 1);
    }
}

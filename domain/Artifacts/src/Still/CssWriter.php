<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * Writes pieces of CSS anew, without a single `<` that is not followed by a space.
 */
final readonly class CssWriter
{
    /**
     * @param  list<CssPiece>  $pieces
     * @return string
     */
    public function write(array $pieces): string
    {
        $written = [];

        foreach ($pieces as $at => $piece) {
            $next = $pieces[$at + 1] ?? new CssPiece(CssType::Outside);

            array_push($written, ...$this->piece($piece, $next));
        }

        return implode($written);
    }

    /**
     * The name as it can be read again, with `<` and control characters as their numbers.
     */
    public function name(string $name): string
    {
        $written = [];

        foreach (Utf8::characters($name) as $at => $character) {
            $isDigitFirst = preg_match('/^[0-9]$/D', $character) === 1 && ($at === 0 || ($at === 1 && str_starts_with($name, '-')));

            $written[] = match (true) {
                $isDigitFirst, $character === '<', preg_match('/[\x00-\x1F\x7F]/', $character) === 1 => $this->numbered($character),
                $name === '-' => '\\-',
                strlen($character) > 1, preg_match('/[A-Za-z0-9_-]/', $character) === 1 => $character,
                default => '\\'.$character,
            };
        }

        return implode($written);
    }

    /**
     * The text of the piece, or none for one that is never written.
     *
     * @param  CssPiece  $piece
     * @param  CssPiece  $next
     * @return list<string>
     */
    private function piece(CssPiece $piece, CssPiece $next): array
    {
        $isNeverWritten = in_array($piece->type, [CssType::BadText, CssType::BadUrl, CssType::Outside], true);

        if ($isNeverWritten) {
            return [];
        }

        return [match ($piece->type) {
            CssType::Whitespace => ' ',
            CssType::Comment => '/**/',
            CssType::Ident => $this->name($piece->value),
            CssType::Function => $this->name($piece->value).'('.$this->write($piece->inside).')',
            CssType::AtKeyword => '@'.$this->name($piece->value),
            CssType::Hash => '#'.$this->hashOf($piece),
            CssType::Text => $this->text($piece->value),
            CssType::Url => 'url('.$piece->value.')',
            CssType::Number => $this->dimension($piece),
            CssType::Delim => $piece->value === '<' && $next->type !== CssType::Whitespace ? '< ' : $piece->value,
            CssType::Colon => ':',
            CssType::Semicolon => ';',
            CssType::Comma => ',',
            CssType::Paren => '('.$this->write($piece->inside).')',
            CssType::Square => '['.$this->write($piece->inside).']',
            CssType::Curly => '{'.$this->write($piece->inside).'}',
            CssType::Close => $piece->value,
        }];
    }

    /**
     * What follows the `#`: a name on its own, or any run of name characters.
     *
     * @param  CssPiece  $piece
     * @return string
     */
    private function hashOf(CssPiece $piece): string
    {
        if ($piece->isId) {
            return $this->name($piece->value);
        }

        return $this->hashName($piece->value);
    }

    /**
     * The value between quotes, with each sign that could end them written as its code.
     */
    private function text(string $value): string
    {
        $escaped = strtr($value, [
            '\\' => '\\\\',
            '"' => '\\"',
            '<' => '\\3c ',
            "\n" => '\\a ',
            "\t" => '\\9 ',
        ]);

        return '"'.preg_replace_callback(
            '/[\x00-\x1F\x7F]/',
            fn (array $found): string => $this->numbered($found[0]),
            $escaped,
        ).'"';
    }

    /**
     * The name of a hash, written so it reads back the same.
     */
    private function hashName(string $name): string
    {
        return (string) preg_replace_callback(
            '/[^A-Za-z0-9_\-\x80-\xFF]/',
            $this->escapedIn(...),
            $name,
        );
    }

    /**
     * A number with its unit behind it, when it has one.
     */
    private function dimension(CssPiece $number): string
    {
        foreach ($number->unit as $unit) {
            return $number->value.$this->unit($unit);
        }

        return $number->value;
    }

    /**
     * The unit of a dimension, written so it is not read as a power.
     */
    private function unit(string $unit): string
    {
        if ($unit === '%') {
            return $unit;
        }

        $readsAsPower = preg_match('/^[eE][+-]?\d/', $unit) === 1;

        if ($readsAsPower) {
            return $this->numbered($unit[0]).$this->name(substr($unit, 1));
        }

        return $this->name($unit);
    }

    /**
     * The character written as an escape by its number.
     */
    private function numbered(string $character): string
    {
        return '\\'.dechex(Utf8::number($character)).' ';
    }

    /**
     * The found character as CSS takes it in a name.
     *
     * @param  array<array-key, string>  $found
     * @return string
     */
    private function escapedIn(array $found): string
    {
        if ($found[0] === '<') {
            return $this->numbered('<');
        }

        return '\\'.$found[0];
    }
}

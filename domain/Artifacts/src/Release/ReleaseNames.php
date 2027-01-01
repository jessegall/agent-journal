<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

use Domain\Artifacts\Still\CssPiece;
use Domain\Artifacts\Still\CssTokenizer;
use Domain\Artifacts\Still\CssType;
use Domain\Artifacts\Still\CssWriter;

/**
 * Reads the names the CSS of a public copy gives: every word that is none of CSS, and its classes, ids and attributes.
 */
final readonly class ReleaseNames
{
    public function __construct(
        private CssTokenizer $tokenizer = new CssTokenizer(),
        private CssWriter $writer = new CssWriter(),
        private CssWords $known = new CssWords(),
    ) {}

    /**
     * The names a stylesheet or the declarations of a `style` attribute give.
     *
     * @param  string  $css
     * @return list<string>
     */
    public function of(string $css): array
    {
        return $this->inBlock($this->tokenizer->pieces($css));
    }

    /**
     * @param  list<CssPiece>  $pieces  the rules and declarations of a stylesheet or a block
     * @return list<string>
     */
    private function inBlock(array $pieces): array
    {
        $names = [];
        $item = [];

        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Curly && ! $this->isCustom($item)) {
                array_push($names, ...$this->inPrelude($item), ...$this->inBlock($piece->inside));

                $item = [];

                continue;
            }

            if ($piece->type === CssType::Semicolon) {
                array_push($names, ...$this->inStatement($item));

                $item = [];

                continue;
            }

            $item[] = $piece;
        }

        return [...$names, ...$this->inStatement($item)];
    }

    /**
     * @param  list<CssPiece>  $item  what stands before a semicolon or the end of a block
     * @return list<string>
     */
    private function inStatement(array $item): array
    {
        $words = $this->words($item);

        if ($words === []) {
            return [];
        }

        if ($words[0]->type === CssType::AtKeyword) {
            return $this->inPrelude($item);
        }

        $value = array_slice($item, (int) array_search($words[0], $item, true) + 1);

        return [...$this->unknown($words[0]->value), ...$this->inValue($value)];
    }

    /**
     * The runs of words of a value that hold a name, and the names of its functions, units and addresses.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<string>
     */
    private function inValue(array $pieces): array
    {
        $names = [];
        $run = [];

        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Ident) {
                $run[] = $piece->value;

                continue;
            }

            if ($piece->isSpace()) {
                continue;
            }

            array_push($names, ...$this->ofRun($run), ...$this->ofPiece($piece), ...$this->inValue($piece->inside));

            $run = [];
        }

        return [...$names, ...$this->ofRun($run)];
    }

    /**
     * The words that stand beside each other, as one name, when one of them is none of CSS.
     *
     * @param  list<string>  $run
     * @return list<string>
     */
    private function ofRun(array $run): array
    {
        if (array_all($run, $this->known->holds(...))) {
            return [];
        }

        return [implode(' ', $run)];
    }

    /**
     * The name a function, a number or an address gives by itself.
     *
     * @param  CssPiece  $piece
     * @return list<string>
     */
    private function ofPiece(CssPiece $piece): array
    {
        return match (true) {
            $piece->type === CssType::Function => $this->unknown($piece->value),
            $piece->type === CssType::Number && $piece->unit->isDefined() => $this->unknown($piece->unit->get()),
            $piece->type === CssType::Url && str_starts_with($piece->value, '#') => [substr($piece->value, 1)],
            default => [],
        };
    }

    /**
     * The word, when it is none of CSS.
     *
     * @param  string  $word
     * @return list<string>
     */
    private function unknown(string $word): array
    {
        return $this->ofRun([$word]);
    }

    /**
     * The names of a selector or of the head of an at-rule.
     *
     * @param  list<CssPiece>  $item
     * @return list<string>
     */
    private function inPrelude(array $item): array
    {
        $words = $this->words($item);

        if ($words !== [] && $words[0]->type === CssType::AtKeyword) {
            if (strtolower($words[0]->value) !== 'layer') {
                return $this->inValue(array_slice($item, (int) array_search($words[0], $item, true) + 1));
            }

            $layers = array_slice($item, (int) array_search($words[0], $item, true) + 1);

            return array_map($this->writer->write(...), CssPiece::split($layers, CssType::Comma));
        }

        return $this->inSelector($item);
    }

    /**
     * @param  list<CssPiece>  $pieces
     * @return list<string>
     */
    private function inSelector(array $pieces): array
    {
        $names = [];

        foreach ($pieces as $at => $piece) {
            $previous = $pieces[$at - 1] ?? new CssPiece(CssType::Outside);

            if ($this->isClassOrId($piece, $previous)) {
                $names[] = $piece->value;
            } elseif ($piece->type === CssType::Ident && $previous->type !== CssType::Colon) {
                array_push($names, ...$this->unknown($piece->value));
            }

            if ($piece->type === CssType::Square) {
                $asked = array_filter($this->words($piece->inside), $this->isName(...));

                array_push($names, ...array_column($asked, 'value'));
            } else {
                array_push($names, ...$this->ofPiece($piece), ...$this->inSelector($piece->inside));
            }
        }

        return $names;
    }

    /**
     * Whether the selector piece names a class or id.
     */
    private function isClassOrId(CssPiece $piece, CssPiece $previous): bool
    {
        return $piece->type === CssType::Hash
            || $piece->type === CssType::Ident && $previous->isDelim('.');
    }

    /**
     * Whether the piece of an attribute selector is no sign, such as `=`.
     */
    private function isName(CssPiece $piece): bool
    {
        return $piece->type !== CssType::Delim;
    }

    /**
     * Whether what is read so far is a custom property, whose value may hold a block.
     *
     * @param  list<CssPiece>  $item
     * @return bool
     */
    private function isCustom(array $item): bool
    {
        $words = $this->words($item);

        return count($words) > 1 && str_starts_with($words[0]->value, '--') && $words[1]->type === CssType::Colon;
    }

    /**
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function words(array $pieces): array
    {
        return array_values(array_filter($pieces, static fn (CssPiece $piece): bool => $piece->isWord()));
    }
}

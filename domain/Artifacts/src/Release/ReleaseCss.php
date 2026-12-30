<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Still\CssPiece;
use Domain\Artifacts\Still\CssTokenizer;
use Domain\Artifacts\Still\CssType;
use Domain\Artifacts\Still\CssWriter;
use Illuminate\Support\Str;

/**
 * Writes the CSS of a finished screen anew without anything that changes with time, touch or the device, and notes what
 * of the screen it names.
 */
final readonly class ReleaseCss
{
    /**
     * The beginnings of the properties that move, or follow the colours of the device.
     */
    private const array LEFT_OUT_PROPERTIES = [
        'animation',
        'transition',
        'view-transition',
        'view-timeline',
        'scroll-timeline',
        'timeline-scope',
        'scroll-behavior',
        'interpolate-size',
        'color-scheme',
    ];

    /**
     * The functions whose value the device decides.
     */
    private const array DEVICE_FUNCTIONS = ['env', 'light-dark'];

    private const array RULES = ['media', 'layer', 'font-face'];

    /**
     * The words a media condition may hold: how to join, the screen itself, and its width and height.
     */
    private const array MEDIA_WORDS = [
        'and',
        'or',
        'not',
        'only',
        'all',
        'screen',
        'width',
        'min-width',
        'max-width',
        'height',
        'min-height',
        'max-height',
    ];

    private const array MEDIA_FUNCTIONS = ['calc', 'min', 'max', 'clamp'];

    /**
     * The states and parts a selector may name: those that no touch, pointer, time or visit changes.
     */
    private const array PSEUDO_NAMES = [
        'root',
        'first-child',
        'last-child',
        'only-child',
        'nth-child',
        'nth-last-child',
        'first-of-type',
        'last-of-type',
        'only-of-type',
        'nth-of-type',
        'nth-last-of-type',
        'empty',
        'not',
        'is',
        'where',
        'has',
        'lang',
        'dir',
        'disabled',
        'enabled',
        'checked',
        'read-only',
        'read-write',
        'required',
        'optional',
        'before',
        'after',
        'first-line',
        'first-letter',
        'marker',
        'placeholder',
    ];

    /**
     * The elements that are written as plain blocks, each with the class that stands for it.
     */
    public const array PLAIN_BLOCKS = [
        'details' => 'journal-details',
        'summary' => 'journal-summary',
    ];

    public function __construct(
        private Named $named,
        private CssTokenizer $tokenizer = new CssTokenizer(),
        private CssWriter $writer = new CssWriter(),
    ) {}

    /**
     * The stylesheet with what may stay.
     */
    public function stylesheet(string $css): string
    {
        return $this->block($this->tokenizer->pieces($css), isTopLevel: true);
    }

    /**
     * The declarations of a `style` attribute with what may stay.
     */
    public function declarations(string $css): string
    {
        return implode(';', $this->kept(CssPiece::split($this->tokenizer->pieces($css), CssType::Semicolon)));
    }

    /**
     * Whether the value of an attribute that holds CSS may stay, noting what it names.
     */
    public function keepsValue(string $css): bool
    {
        return $this->isSettled($this->tokenizer->pieces($css));
    }

    /**
     * Whether the last word the declarations say about `display` is `none`.
     */
    public function hidesItself(string $css): bool
    {
        $display = [];

        foreach (CssPiece::split($this->tokenizer->pieces($css), CssType::Semicolon) as $part) {
            $words = $this->words($part);

            if (count($words) < 3 || strtolower($words[0]->value) !== 'display') {
                continue;
            }

            $isImportant = $words[count($words) - 2]->isDelim('!');

            $display[$isImportant] = strtolower($words[2]->value);
        }

        return ($display[true] ?? $display[false] ?? null) === 'none';
    }

    /**
     * The words the strings of the CSS hold.
     *
     * @param  string  $css
     * @return list<string>
     */
    public function strings(string $css): array
    {
        $strings = [];
        $stack = array_reverse($this->tokenizer->pieces($css));

        while ($stack !== []) {
            $piece = array_pop($stack);

            if ($piece->type === CssType::Text) {
                $strings[] = $piece->value;
            }

            array_push($stack, ...array_reverse($piece->inside));
        }

        return $strings;
    }

    /**
     * The rules and declarations of a stylesheet or a block.
     *
     * @param  list<CssPiece>  $pieces
     * @param  bool  $isTopLevel
     * @return string
     */
    private function block(array $pieces, bool $isTopLevel = false): string
    {
        $written = [];
        $declarations = [];
        $item = [];

        foreach ($pieces as $piece) {
            if ($item === [] && $piece->isBetweenStatements()) {
                continue;
            }

            $isAtRule = ($item[0] ?? $piece)->type === CssType::AtKeyword;

            if ($piece->endsStatement($isAtRule, $isTopLevel)) {
                if ($isAtRule) {
                    $written = [...$written, ...$this->atRule($item)];
                } else {
                    array_push($declarations, ...$this->kept([$item]));
                }

                $item = [];

                continue;
            }

            if ($piece->type === CssType::Curly && ($isAtRule || $isTopLevel || ! $this->isCustom($item))) {
                $written[] = $this->ended($declarations);

                $rule = $this->writtenRule($isAtRule, $item, $piece);
                $written = [...$written, ...$rule];

                $declarations = [];
                $item = [];

                continue;
            }

            $item[] = $piece;
        }

        if (CssPiece::startsAtRule($item)) {
            $written = [...$written, ...$this->atRule($item)];
        } elseif ($item !== [] && ! $isTopLevel) {
            array_push($declarations, ...$this->kept([$item]));
        }

        $written[] = implode(';', $declarations);

        return implode($written);
    }

    /**
     * The declarations before a rule, ended with their semicolon.
     *
     * @param  list<string>  $declarations
     * @return string
     */
    private function ended(array $declarations): string
    {
        return implode(array_map(static fn (string $declaration): string => "{$declaration};", $declarations));
    }

    /**
     * A rule that starts with `@`, or nothing when it may not stay.
     *
     * @param  list<CssPiece>  $item
     * @param  CssPiece  ...$blocks
     * @return Option<string>
     */
    private function atRule(array $item, CssPiece ...$blocks): Option
    {
        $name = strtolower($item[0]->value);
        $prelude = $this->trimmed(array_slice($item, 1));

        if (! in_array($name, self::RULES, true) || ($name === 'media' && ! $this->isAboutSize($prelude))) {
            return new None();
        }

        $head = rtrim('@'.$name.' '.$this->writer->write($prelude));

        if ($blocks === []) {
            if ($name === 'layer') {
                return new Some($head.';');
            }

            return new None();
        }

        return new Some($head.'{'.$this->block($blocks[0]->inside, isTopLevel: $name !== 'font-face').'}');
    }

    /**
     * Whether a media condition asks nothing but the width and height of the screen.
     *
     * @param  list<CssPiece>  $pieces
     * @return bool
     */
    private function isAboutSize(array $pieces): bool
    {
        foreach ($pieces as $piece) {
            $isAllowed = match ($piece->type) {
                CssType::Ident => in_array(strtolower($piece->value), self::MEDIA_WORDS, true),
                CssType::Function => in_array(strtolower($piece->value), self::MEDIA_FUNCTIONS, true),
                default => true,
            };

            if (! $isAllowed || ! $this->isAboutSize($piece->inside)) {
                return false;
            }
        }

        return true;
    }

    /**
     * A style rule with the selectors that may stay, or nothing when none may.
     *
     * @param  list<CssPiece>  $item
     * @param  CssPiece  $block
     * @return Option<string>
     */
    private function styleRule(array $item, CssPiece $block): Option
    {
        $selectors = [];

        foreach (CssPiece::split($this->trimmed($item), CssType::Comma) as $part) {
            $selector = $this->trimmed($part);

            if ($selector !== [] && $this->isSettledSelector($selector)) {
                $plain = $this->plain($selector);

                $this->note($plain);

                $selectors[] = $this->writer->write($plain);
            }
        }

        if ($selectors === []) {
            return new None();
        }

        return new Some(implode(',', $selectors).'{'.$this->block($block->inside).'}');
    }

    /**
     * Whether every state and part the selector names stays as it is.
     *
     * @param  list<CssPiece>  $pieces
     * @return bool
     */
    private function isSettledSelector(array $pieces): bool
    {
        foreach ($pieces as $at => $piece) {
            $next = $pieces[$at + 1] ?? new CssPiece(CssType::Outside);
            $isNaming = $piece->type === CssType::Colon && $next->type !== CssType::Colon;

            $isUnknown = $isNaming && ! in_array(strtolower($next->value), self::PSEUDO_NAMES, true);

            if ($isUnknown || ! $this->isSettledSelector($piece->inside)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The selector as it matches the plain blocks: their class in place of their name, and no `[open]`, which they
     * always are.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function plain(array $pieces): array
    {
        $written = [];
        $previous = new CssPiece(CssType::Whitespace);

        foreach ($pieces as $at => $piece) {
            if ($piece->type === CssType::Square && $this->isOpenMark($piece)) {
                $next = $pieces[$at + 1] ?? new CssPiece(CssType::Whitespace);

                if ($this->startsCompound($previous) && $this->startsCompound($next)) {
                    $written[] = new CssPiece(CssType::Delim, '*');
                }

                continue;
            }

            $class = $this->plainBlockOf($piece, $previous);

            foreach ($class as $plain) {
                array_push($written, new CssPiece(CssType::Delim, '.'), new CssPiece(CssType::Ident, $plain));
            }

            if ($class->isEmpty()) {
                $written[] = $this->plainInside($piece);
            }

            $previous = $piece;
        }

        return $written;
    }

    /**
     * The class the piece is written as, when it names a plain block as an element.
     *
     * @param  CssPiece  $piece
     * @param  CssPiece  $previous
     * @return Option<string>
     */
    private function plainBlockOf(CssPiece $piece, CssPiece $previous): Option
    {
        if ($piece->type !== CssType::Ident || ! $this->startsCompound($previous)) {
            return new None();
        }

        return Option::fromArraysValue(self::PLAIN_BLOCKS, strtolower($piece->value));
    }

    /**
     * The piece with the selectors inside its brackets made plain too.
     */
    private function plainInside(CssPiece $piece): CssPiece
    {
        if ($piece->type === CssType::Function) {
            $piece->changeInside($this->plain(...));
        }

        return $piece;
    }

    /**
     * Whether a name after this piece is that of an element.
     */
    private function startsCompound(CssPiece $previous): bool
    {
        return $previous->isSpace()
            || $previous->type === CssType::Comma
            || in_array($previous->value, ['>', '+', '~', '|'], true) && $previous->type === CssType::Delim;
    }

    /**
     * Whether the square brackets ask for the `open` attribute.
     */
    private function isOpenMark(CssPiece $square): bool
    {
        return strtolower(($this->words($square->inside)[0] ?? new CssPiece(CssType::Outside))->value) === 'open';
    }

    /**
     * Notes the classes and ids the selector names.
     *
     * @param  list<CssPiece>  $pieces
     */
    private function note(array $pieces): void
    {
        foreach ($pieces as $at => $piece) {
            if ($piece->type === CssType::Hash) {
                $this->named->id($piece->value);
            }

            if ($piece->type === CssType::Ident && ($pieces[$at - 1] ?? $piece)->isDelim('.')) {
                $this->named->class($piece->value);
            }

            if ($piece->type === CssType::Square) {
                $attribute = strtolower(($this->words($piece->inside)[0] ?? $piece)->value);

                $this->named->attributeAsked($attribute);
            } else {
                $this->note($piece->inside);
            }
        }
    }

    /**
     * The declarations that stay, each written anew.
     *
     * @param  list<list<CssPiece>>  $items
     * @return list<string>
     */
    private function kept(array $items): array
    {
        $written = [];

        foreach ($items as $item) {
            $pieces = $this->trimmed($item);

            if ($pieces !== [] && $this->mayStay($pieces)) {
                $written[] = $this->writer->write($pieces);
            }
        }

        return $written;
    }

    /**
     * Whether the declaration's pieces may stay: a property that does not move, with a settled value.
     *
     * @param  non-empty-list<CssPiece>  $pieces
     * @return bool
     */
    private function mayStay(array $pieces): bool
    {
        return ! $this->isLeftOut($pieces[0]->value) && $this->isSettled($pieces);
    }

    /**
     * Whether the property is one that moves or follows the device.
     */
    private function isLeftOut(string $property): bool
    {
        $bare = Str::of($property)->lower()->chopStart(['-webkit-', '-moz-', '-ms-', '-o-'])->toString();

        return array_any(self::LEFT_OUT_PROPERTIES, static fn (string $start): bool => str_starts_with($bare, $start));
    }

    /**
     * Whether no function of the pieces asks the device, noting the shapes they name.
     *
     * @param  list<CssPiece>  $pieces
     * @return bool
     */
    private function isSettled(array $pieces): bool
    {
        foreach ($pieces as $piece) {
            if ($piece->type === CssType::Function && in_array(
                strtolower($piece->value),
                self::DEVICE_FUNCTIONS,
                true,
            )) {
                return false;
            }

            if ($piece->type === CssType::Url && str_starts_with($piece->value, '#')) {
                $this->named->id(substr($piece->value, 1));
            }

            if (! $this->isSettled($piece->inside)) {
                return false;
            }
        }

        return true;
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

        return count($words) > 1
            && $words[0]->type === CssType::Ident
            && str_starts_with($words[0]->value, '--')
            && $words[1]->type === CssType::Colon;
    }

    /**
     * The pieces that are neither space nor a comment.
     *
     * @param  list<CssPiece>  $pieces
     * @return list<CssPiece>
     */
    private function words(array $pieces): array
    {
        return array_values(array_filter($pieces, static fn (CssPiece $piece): bool => $piece->isWord()));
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

        while ($first < $end && $pieces[$first]->isSpace()) {
            $first++;
        }

        while ($end > $first && $pieces[$end - 1]->isSpace()) {
            $end--;
        }

        return array_slice($pieces, $first, $end - $first);
    }

    /**
     * The rule as it is written.
     *
     * @param  bool  $isAtRule
     * @param  list<CssPiece>  $item
     * @param  CssPiece  $piece
     * @return Option<string>
     */
    private function writtenRule(bool $isAtRule, array $item, CssPiece $piece): Option
    {
        if ($isAtRule) {
            return $this->atRule($item, $piece);
        }

        return $this->styleRule($item, $piece);
    }
}

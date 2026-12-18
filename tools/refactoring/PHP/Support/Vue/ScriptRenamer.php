<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Architecture\Support\VueText;
use Tools\Refactoring\PHP\Support\SourceEdit;

/**
 * Gives names of a component's script another name, in the script and in the code of the template.
 */
final readonly class ScriptRenamer
{
    /**
     * The token.
     */
    private const string TOKEN = '~/\*.*?\*/|//[^\n]*|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|`(?:\\\\.|[^`\\\\])*`|[A-Za-z_$][\w$]*|\s+|\.\.\.|.~s';

    /**
     * The script.
     */
    private const string SCRIPT = '~<script setup[^>]*>\n(.*?)</script>~s';

    /**
     * @param  array<string, string>  $names  the new name by the old one
     */
    public function __construct(private array $names) {}

    /**
     * The code of the Vue file with the new names.
     */
    public function renamed(string $code): string
    {
        $edits = [];

        if (preg_match(self::SCRIPT, $code, $script, PREG_OFFSET_CAPTURE) === 1) {
            $edits[] = $this->edit($script[1][0], $script[1][1]);
        }

        foreach (VueTemplateReader::templateOf($code)?->withDescendants() ?? [] as $element) {
            foreach ($element->attributes as $attribute) {
                if ($attribute->isBound() && $attribute->value !== null) {
                    $offset = strpos($code, $attribute->value, $attribute->start + strlen($attribute->name));

                    $edits[] = $this->edit($attribute->value, (int) $offset);
                }
            }

            foreach ($element->children as $child) {
                array_push($edits, ...($child instanceof VueText ? $this->editsIn($child) : []));
            }
        }

        usort($edits, static fn (SourceEdit $one, SourceEdit $other): int => $other->start <=> $one->start);

        foreach ($edits as $edit) {
            $code = $edit->appliedTo($code);
        }

        return $code;
    }

    /**
     * @param  VueText  $text
     * @return list<SourceEdit>
     */
    private function editsIn(VueText $text): array
    {
        preg_match_all('/\{\{(.*?)\}\}/s', $text->text, $values, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $value): SourceEdit => $this->edit($value[0], $text->start + $value[1]), $values[1]);
    }

    /**
     * @param  string  $code
     * @param  int  $start
     * @return SourceEdit
     */
    private function edit(string $code, int $start): SourceEdit
    {
        return SourceEdit::between($start, $start + strlen($code), $this->renamedIn($code));
    }

    /**
     * The TypeScript with the new names: a field of something else and a key keep their name, and a value written by its name alone
     * in an object keeps its key.
     */
    private function renamedIn(string $code): string
    {
        preg_match_all(self::TOKEN, $code, $matches);

        $tokens = $matches[0];
        $words = array_values(array_filter($tokens, static fn (string $token): bool => Option::fromValue(trim($token))->isDefined()));
        $writtenPieces = [];
        $position = 0;
        $lists = [];

        foreach ($tokens as $token) {
            if (Option::fromValue(trim($token))->isEmpty()) {
                $writtenPieces[] = $token;

                continue;
            }

            $before = Option::fromArraysValue($words, $position - 1);
            $after = Option::fromArraysValue($words, $position + 1);

            if ($token === '{') {
                $lists[] = self::isOneOf(['(', ',', '=', ':', '[', '?', 'return', '...'], $before);
            } elseif ($token === '}') {
                array_pop($lists);
            }

            $isInObject = array_last($lists) === true;
            $isEntry = $isInObject && self::isOneOf(['{', ','], $before);
            $name = $this->names[$token] ?? null;

            $writtenPieces[] = match (true) {
                str_starts_with($token, '`') => $this->renamedInText($token),
                $name === null, self::isOneOf(['.'], $before), $isEntry && self::isOneOf([':'], $after) => $token,
                $isEntry && self::isOneOf([',', '}'], $after) => "{$token}: {$name}",
                default => $name,
            };

            $position++;
        }

        return implode($writtenPieces);
    }

    /**
     * The text with the new names in the values it holds.
     */
    private function renamedInText(string $text): string
    {
        return (string) preg_replace_callback(
            '/\$\{([^{}]*)\}/',
            fn (array $value): string => '${'.$this->renamedIn($value[1]).'}',
            $text,
        );
    }

    /**
     * Whether the word is there and is one of the words.
     *
     * @param  list<string>  $words
     * @param  Option<string>  $word
     * @return bool
     */
    private static function isOneOf(array $words, Option $word = new None()): bool
    {
        return $word->filter(in_array(?, $words, true))->isDefined();
    }
}

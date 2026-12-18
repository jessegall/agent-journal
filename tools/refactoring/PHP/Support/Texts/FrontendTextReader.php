<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;
use Tests\Architecture\Support\FrontendTextScan;

/**
 * Reads the texts of a Vue or TypeScript file: between the tags of a template, in the attributes and keys that show on a page,
 * and each quoted sentence in the code.
 */
final class FrontendTextReader
{
    /**
     * How many of the text's first words its key ends with.
     */
    public const int WORDS_IN_KEY = 4;

    /**
     * The start of a place in the code that a developer alone reads.
     */
    private const string DEVELOPER_ERROR = '/(super|new \w*Error|console\.\w+)\(\s*$/';

    /**
     * Every text of the file, in its order.
     *
     * @param  string  $code
     * @param  string  $path
     * @param  string  $relativePath
     * @return list<ProjectText>
     */
    public function textsOf(string $code, string $path, string $relativePath): array
    {
        $found = $this->betweenTags($code) + $this->inAttributes($code) + $this->inCode($code);

        ksort($found);

        $texts = [];

        foreach ($found as $offset => [$words, $position]) {
            $before = substr($code, 0, $position->start);
            $line = substr_count(substr($code, 0, $offset), "\n") + 1;

            $text = ProjectText::moved($words, $path, $line, TextKeyName::FRONTEND, $position);
            $key = TextKeyName::ofFrontendFile($relativePath, $text->slug(self::WORDS_IN_KEY));

            if (preg_match(self::DEVELOPER_ERROR, $before) === 1) {
                $texts[] = ProjectText::left($words, $path, $line, $key, 'an error only a developer sees');

                continue;
            }

            $texts[] = $text->withKey($key);
        }

        return $texts;
    }

    /**
     * The texts between the tags of the template, by their offset.
     *
     * @param  string  $code
     * @return array<int, array{string, FrontendTextPosition}>
     */
    private function betweenTags(string $code): array
    {
        $start = strpos($code, '<template>');

        if ($start === false) {
            return [];
        }

        $template = substr($code, 0, (int) strrpos($code, '</template>'));

        preg_match_all('/(?<![=-])>([^<>]+)</', $template, $between, PREG_OFFSET_CAPTURE, $start);

        $texts = [];

        foreach ($between[1] as [$written, $offset]) {
            $text = trim($written);
            $position = $offset + strspn($written, " \n\t");

            $length = strlen($text);
            $before = new Some('{{ ');
            $after = new Some(' }}');

            $texts += $this->textAt($position, $text, $position, $length, '"', $before, $after);
        }

        return $texts;
    }

    /**
     * The fixed texts of the attributes that show on a page, by their offset.
     *
     * @param  string  $code
     * @return array<int, array{string, FrontendTextPosition}>
     */
    private function inAttributes(string $code): array
    {
        $end = (int) strrpos($code, '</template>');

        preg_match_all('/\s((?:'.FrontendTextScan::LABEL_KEYS.')=")([^"{}]+)"/', substr($code, 0, $end), $attributes, PREG_OFFSET_CAPTURE);

        $texts = [];

        foreach ($attributes[2] as $index => [$written, $offset]) {
            [$opening, $start] = $attributes[1][$index];

            $length = strlen($opening.$written);
            $before = new Some(":{$opening}");

            $texts += $this->textAt($offset, $written, $start, $length, "'", $before);
        }

        return $texts;
    }

    /**
     * The quoted sentences of the code, a quoted word behind a key that shows on a page, and one with a capital that is an
     * argument of its own, by their offset.
     *
     * @param  string  $code
     * @return array<int, array{string, FrontendTextPosition}>
     */
    private function inCode(string $code): array
    {
        $readable = (string) preg_replace_callback(
            '~/\*.*?\*/|(?<!:)//[^\n]*|<!--.*?-->|`[^`]*`~s',
            static fn (array $found): string => self::isOneLineText($found[0]) ? $found[0] : str_repeat(' ', strlen($found[0])),
            $code,
        );

        $keys = Str::remove('-', FrontendTextScan::LABEL_KEYS);
        $sentence = '/(["`\'])((?:[A-Z]|\$\{[^}]+\} )(?:(?!\1)[^\n<>=])*\s(?:(?!\1)[^\n<>=])*)\1/';
        $label = '/\b(?:'.$keys.')\s*:\s*(["`\'])((?:(?!\1)[^\n])+)\1/';
        $argument = '/(?<=\(|, )(["\'])([A-Z][a-z]+)\1(?=, [\[{])/';

        $template = [
            (int) strpos($code, '<template>'),
            (int) strrpos($code, '</template>'),
        ];

        $texts = [];

        foreach ([
            $sentence,
            $label,
            $argument,
        ] as $pattern) {
            preg_match_all($pattern, $readable, $found, PREG_OFFSET_CAPTURE);

            foreach ($found[2] as [$written, $offset]) {
                $isInTemplate = $offset > $template[0] && $offset < $template[1];
                $quote = $isInTemplate ? "'" : '"';

                $start = $offset - 1;
                $length = strlen($written) + 2;

                $texts += $this->textAt($offset, $written, $start, $length, $quote);
            }
        }

        return $texts;
    }

    /**
     * Whether the code is a template text on one line, and no comment or text over several lines, which is code of its own.
     */
    private static function isOneLineText(string $code): bool
    {
        return str_starts_with($code, '`') && ! str_contains($code, "\n");
    }

    /**
     * The text with its place, by its offset; empty for code that holds no text.
     *
     * @param  int  $offset
     * @param  string  $written
     * @param  int  $start
     * @param  int  $length
     * @param  string  $quote
     * @param  Option<string>  $before
     * @param  Option<string>  $after
     * @return array<int, array{string, FrontendTextPosition}>
     */
    private function textAt(
        int $offset,
        string $written,
        int $start,
        int $length,
        string $quote,
        Option $before = new None(),
        Option $after = new None(),
    ): array {
        $arguments = [];
        $words = $this->withArguments($written, $arguments);

        if (! FrontendTextScan::isReadable($written) || ! $this->saysSomething($words)) {
            return [];
        }

        return [
            $offset => [
                $words,
                new FrontendTextPosition($start, $length, $quote, $arguments, $before, $after),
            ],
        ];
    }

    /**
     * Whether the words hold more than arguments, and are no list of style classes, no colour and no code.
     */
    private function saysSomething(string $words): bool
    {
        $withoutArguments = MatchRemover::remove('/:[a-z_]+/', $words);
        $hasWord = preg_match(FrontendTextScan::WHOLE_WORD, $withoutArguments) === 1;
        $isStyle = preg_match('/^[^\p{Lu}]*\b[a-z]+-[a-z0-9\[]+/u', $withoutArguments) === 1;
        $isCode = preg_match('/\w extends \w|\w\.\w+\(|^#|^\p{Lu}+$/u', $words) === 1;

        return $hasWord && ! $isStyle && ! $isCode;
    }

    /**
     * The text on one line with an argument for each value in it, whose code is added to the arguments.
     *
     * @param  string  $written
     * @param  array<string, string>  $arguments
     * @return string
     */
    private function withArguments(string $written, array &$arguments): string
    {
        $words = preg_replace_callback(
            '/\{\{\s*(.*?)\s*\}\}|\$\{(.*?)\}/s',
            function (array $value) use (&$arguments): string {
                $code = $value[2] ?? $value[1];
                $short = $this->argumentName($code);
                $name = $short;
                $number = 2;

                while (($arguments[$name] ?? $code) !== $code) {
                    $name = "{$short}_{$number}";
                    $number++;
                }

                $arguments[$name] = $code;

                return ":{$name}";
            },
            $written,
        );

        return FrontendTextScan::oneLine((string) $words);
    }

    /**
     * The name a value gets by what it is written as.
     */
    private function argumentName(string $expression): string
    {
        $isPath = preg_match('/^[\w.]*?(\w+)(?:\.value)?$/', $expression, $name) === 1;

        if ($isPath) {
            return strtolower((string) preg_replace('/(?<=[a-z])([A-Z])/', '_$1', $name[1]));
        }

        return 'value';
    }
}

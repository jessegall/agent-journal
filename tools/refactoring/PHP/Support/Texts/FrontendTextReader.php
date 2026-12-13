<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use Tests\Architecture\Support\FrontendTextScan;
use Tools\Refactoring\PHP\Support\TreeFile;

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
     * Every text of the file, in its order.
     *
     * @return list<ProjectText>
     */
    public function textsOf(TreeFile $file, string $relativePath): array
    {
        $found = $this->betweenTags($file->code) + $this->inAttributes($file->code) + $this->inCode($file->code);

        ksort($found);

        $texts = [];

        foreach ($found as $offset => $words) {
            $line = substr_count(substr($file->code, 0, $offset), "\n") + 1;
            $text = ProjectText::moved($words, $file->path, $line, 'core');
            $key = TextKeyName::ofFrontendFile($relativePath, $text->slug(self::WORDS_IN_KEY));

            $texts[] = $text->withKey($key);
        }

        return $texts;
    }

    /**
     * The texts between the tags of the template, by their offset, with an argument for each value in them.
     *
     * @return array<int, string>
     */
    private function betweenTags(string $code): array
    {
        $start = strpos($code, '<template>');

        if ($start === false) {
            return [];
        }

        $template = substr($code, 0, (int) strrpos($code, '</template>'));

        preg_match_all('/(?<![=-])>([^<>]+)</', $template, $between, PREG_OFFSET_CAPTURE, $start);

        return $this->readable($between[1]);
    }

    /**
     * The fixed texts of the attributes that show on a page.
     *
     * @return array<int, string>
     */
    private function inAttributes(string $code): array
    {
        preg_match_all('/\s(?:'.FrontendTextScan::LABEL_KEYS.')="([^"{}]+)"/', $code, $attributes, PREG_OFFSET_CAPTURE);

        return $this->readable($attributes[1]);
    }

    /**
     * The quoted sentences of the code, and a quoted word behind a key that shows on a page.
     *
     * @return array<int, string>
     */
    private function inCode(string $code): array
    {
        $withoutComments = (string) preg_replace_callback(
            '~/\*.*?\*/|(?<!:)//[^\n]*|<!--.*?-->~s',
            static fn (array $comment): string => str_repeat(' ', strlen($comment[0])),
            $code,
        );

        preg_match_all('/["`\']((?:[A-Z]|\$\{[^}]+\} )[^"`\n<>=]*\s[^"`\n<>=]*)["`\']/', $withoutComments, $sentences, PREG_OFFSET_CAPTURE);

        $keys = str_replace('-', '', FrontendTextScan::LABEL_KEYS);

        preg_match_all('/\b(?:'.$keys.')\s*:\s*["`\']([^"`\'\n]+)["`\']/', $withoutComments, $labels, PREG_OFFSET_CAPTURE);

        return $this->readable($sentences[1]) + $this->readable($labels[1]);
    }

    /**
     * The matches that hold a text, each on one line.
     *
     * @param  array<int, array{string, int}>  $matches
     * @return array<int, string>
     */
    private function readable(array $matches): array
    {
        $texts = [];

        foreach ($matches as [$written, $offset]) {
            $words = $this->withArguments($written);

            if (FrontendTextScan::isReadable($written) && $this->saysSomething($words)) {
                $texts[$offset + strspn($written, " \n\t")] = $words;
            }
        }

        return $texts;
    }

    /**
     * Whether the words hold more than arguments, and are no list of style classes and no code.
     */
    private function saysSomething(string $words): bool
    {
        $withoutArguments = (string) preg_replace('/:[a-z_]+/', '', $words);
        $hasWord = preg_match('/\p{L}{3,}/u', $withoutArguments) === 1;
        $isStyle = preg_match('/^[^\p{Lu}]*\b[a-z]+-[a-z0-9\[]+/u', $withoutArguments) === 1;
        $isCode = preg_match('/\w extends \w|\w\.\w+\(/', $words) === 1;

        return $hasWord && ! $isStyle && ! $isCode;
    }

    /**
     * @return string
     */
    private function withArguments(string $written): string
    {
        $words = preg_replace_callback(
            '/\{\{\s*(.*?)\s*\}\}|\$\{(.*?)\}/s',
            fn (array $value): string => ':'.$this->argumentName($value[2] ?? $value[1]),
            $written,
        );

        return FrontendTextScan::oneLine((string) $words);
    }

    /**
     * @return string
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

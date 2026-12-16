<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\FrontendTextScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every text a user reads on screen, for review: a .vue template's text and label-like attributes, label-like keys in
 * .vue and .ts scripts, and the strings a PHP method named for a screen text returns. Each fact is "line<TAB>text"; the
 * texts not on the reviewed list are the faults, and the accept-screen-texts tool records them as reviewed.
 *
 * @extends CodeValidator<string>
 */
final readonly class ScreenTextValidator extends CodeValidator
{
    /**
     * PHP methods whose returned strings a user reads.
     */
    private const array TEXT_METHODS = [
        'label',
        'labels',
        'description',
        'title',
        'heading',
        'summary',
        'placeholder',
        'hint',
        'messages',
    ];

    /**
     * The skipped path segments.
     */
    private const array SKIPPED_PATH_SEGMENTS = [
        '/generated/',
        '.test.',
        '/node_modules/',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'screen-texts:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
            '*.ts',
            '*.php',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('app'),
            ...self::domainCode(),
            ...self::domainFolders('resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (array_any(self::SKIPPED_PATH_SEGMENTS, fn (string $segment) => str_contains($file->path, $segment))) {
            return [];
        }

        $found = match (pathinfo($file->path, PATHINFO_EXTENSION)) {
            'vue' => [
                ...self::inTemplate($file->code),
                ...self::inScript($file->code),
            ],
            'ts' => self::inScript($file->code),
            default => self::inPhp($file),
        };

        usort($found, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_map(fn (array $text) => "{$text[0]}\t{$text[1]}", $found);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Read each screen text aloud, rewrite what a user would not say (a label is the short word a dashboard '
            .'shows, an explanation a plain sentence), then record them with: php tools/refactor accept-screen-texts';
    }

    /**
     * The texts of the facts of every file as the reviewed list keeps them: each text once, sorted.
     *
     * @param  array<string, list<string>>  $factsByFile
     * @return list<string>
     */
    public static function reviewLines(array $factsByFile): array
    {
        $lines = [];

        foreach ($factsByFile as $facts) {
            array_push($lines, ...array_map(self::textOf(...), $facts));
        }

        $lines = array_values(array_unique($lines));

        sort($lines);

        return $lines;
    }

    /**
     * The texts the reviewed list does not hold, each as "text (file:line)", the first place it is written.
     *
     * @param  array<string, list<string>>  $factsByFile
     * @param  list<string>  $reviewed
     * @return list<string>
     */
    public static function unreviewedOf(array $factsByFile, array $reviewed): array
    {
        $unreviewed = [];

        foreach ($factsByFile as $path => $facts) {
            foreach ($facts as $fact) {
                $text = self::textOf($fact);

                if (! in_array($text, $reviewed, true) && ! isset($unreviewed[$text])) {
                    $line = explode("\t", $fact, 2)[0];

                    $unreviewed[$text] = "{$text} ({$path}:{$line})";
                }
            }
        }

        return array_values($unreviewed);
    }

    /**
     * @param  string  $fact
     * @return string
     */
    private static function textOf(string $fact): string
    {
        return explode("\t", $fact, 2)[1];
    }

    /**
     * The static text between a template's tags and the static values of its label-like attributes.
     *
     * @param  string  $source
     * @return list<array{int, string}>
     */
    private static function inTemplate(string $source): array
    {
        if (self::regexMatch('/<template>(.*)<\/template>/s', $source, $template, PREG_OFFSET_CAPTURE) !== 1) {
            return [];
        }

        [$markup, $offset] = $template[1];
        $texts = [];

        self::regexMatchAll('/>([^<>]+)</', $markup, $between, PREG_OFFSET_CAPTURE);

        foreach ($between[1] as [$text, $at]) {
            $texts[] = self::textAt($text, $source, $offset + $at);
        }

        $attributePattern = '/\s:?(?:'.FrontendTextScan::LABEL_KEYS.')="(?:\'([^\'"]+)\'|([^"{}]+))"/';

        self::regexMatchAll($attributePattern, $markup, $attributes, PREG_OFFSET_CAPTURE);

        foreach ($attributes[0] as $index => [$whole, $at]) {
            $quoted = $attributes[1][$index][0];
            $value = $quoted !== '' ? $quoted : $attributes[2][$index][0];
            $isBound = str_starts_with(ltrim($whole), ':');

            $texts[] = $isBound && $quoted === '' ? null : self::textAt($value, $source, $offset + $at);
        }

        return array_values(array_filter($texts));
    }

    /**
     * A string a script gives to a label-like key, such as { title: 'Rename' }.
     *
     * @param  string  $source
     * @return list<array{int, string}>
     */
    private static function inScript(string $source): array
    {
        $hasScriptTag = self::regexMatch('/<script[^>]*>(.*?)<\/script>/s', $source, $match, PREG_OFFSET_CAPTURE) === 1;

        [$code, $offset] = $hasScriptTag ? $match[1] : [
            $source,
            0,
        ];

        $keys = str_replace('-', '', FrontendTextScan::LABEL_KEYS);

        self::regexMatchAll('/\b(?:'.$keys.')\s*:\s*([\'"`])((?:(?!\1).)+)\1/', $code, $found, PREG_OFFSET_CAPTURE);

        $texts = [];

        foreach ($found[2] as [$text, $at]) {
            $texts[] = self::textAt($text, $source, $offset + $at);
        }

        return array_values(array_filter($texts));
    }

    /**
     * The strings a PHP method named for a screen text holds.
     *
     * @param  ParsedFile  $file
     * @return list<array{int, string}>
     */
    private static function inPhp(ParsedFile $file): array
    {
        $texts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (! in_array($method->name->toLowerString(), self::TEXT_METHODS, true)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], String_::class) as $string) {
                $texts[] = FrontendTextScan::isReadable($string->value)
                    ? [
                        $string->getStartLine(),
                        FrontendTextScan::oneLine($string->value),
                    ]
                    : null;
            }
        }

        return array_values(array_filter($texts));
    }

    /**
     * @param  string  $text
     * @param  string  $source
     * @param  int  $offset
     * @return array{int, string}|null
     */
    private static function textAt(string $text, string $source, int $offset): array|null
    {
        $leading = strlen($text) - strlen(ltrim($text));
        $line = substr_count(substr($source, 0, $offset + $leading), "\n") + 1;

        if (FrontendTextScan::isReadable($text)) {
            return [
                $line,
                FrontendTextScan::oneLine($text),
            ];
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}

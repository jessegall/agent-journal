<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\FrontendTextScan;
use Tests\Architecture\Support\ScriptLabelReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every text a user reads on screen, for review: a .vue template's text and label-like attributes, label-like keys in
 * .vue and .ts scripts, and the strings a PHP method named for a screen text returns. Each fact is "line<TAB>text"; the
 * texts not on the reviewed list are the faults, and the accept-screen-texts tool records them as reviewed. A language
 * file holds texts only, so of those the ones with a word the journal has a name of its own for are found.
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

    private const array SKIPPED_PATH_SEGMENTS = ['/generated/', '.test.', '/node_modules/', '/prompts.php'];

    private const string LANGUAGE_FOLDER = '/lang/en/';

    /**
     * The words a screen says in another way: Your machine for what is local or native, Built-in for what is shipped,
     * Done for completed, Try again for a retry and Folder for a workspace. A keyword of a script, written in capitals,
     * is none of them.
     */
    private const string REFUSED_WORDS = '/(?<!:)\b(?:[Ll]ocal(?:ly)?|[Nn]ative(?:ly)?'
        .'|[Ss]hipped|[Ss]hips with|[Cc]omes with the journal|[Rr]etr(?:y|ied)|[Ww]orkspace|Completed)\b/';

    /**
     * A label that is half a sentence, such as "It adds" or "Its data", and one that ends in three dots without naming
     * what is going on, such as "Delete…" where "Deleting…" is fine.
     */
    private const string REFUSED_LABELS = '/^(?:Its?|They|Their) \w+(?: \w+)?$|^(?!.*ing\b).*…$/u';

    /**
     * What the keys of the texts for an agent hold.
     */
    private const string AGENT_KEYS = '/(?:^|\.)mcp\./';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'screen-texts:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.vue', '*.ts', '*.php'];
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
            base_path('lang'),
            ...self::domainFolders('lang'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (array_any(self::SKIPPED_PATH_SEGMENTS, str_contains($file->path, ?))) {
            return [];
        }

        $found = match (pathinfo($file->path, PATHINFO_EXTENSION)) {
            'vue' => [...self::inTemplate($file->code), ...self::inScript($file->code)],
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
            .'shows, an explanation a plain sentence), then record them with: php tools/refactor accept-screen-texts. '
            .'In a language file say Your machine, not local or native, Built-in, not shipped, Done, not completed, '
            .'Try again, not retry, and Folder, not workspace. A label is no half sentence such as Its data, and has no '
            .'three dots unless work goes on.';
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
        $texts = [];

        foreach (ScriptLabelReader::labelsIn($source) as $offset => $text) {
            $texts[] = self::textAt($text, $source, $offset);
        }

        return array_values(array_filter($texts));
    }

    /**
     * The strings a PHP method named for a screen text holds, or the refused texts of a language file.
     *
     * @param  ParsedFile  $file
     * @return list<array{int, string}>
     */
    private static function inPhp(ParsedFile $file): array
    {
        if (str_contains($file->path, self::LANGUAGE_FOLDER)) {
            return self::inLanguageFile($file);
        }

        $texts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (! in_array($method->name->toLowerString(), self::TEXT_METHODS, true)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], String_::class) as $string) {
                $texts[] = FrontendTextScan::isReadable($string->value)
                    ? [$string->getStartLine(), FrontendTextScan::oneLine($string->value)]
                    : null;
            }
        }

        return array_values(array_filter($texts));
    }

    /**
     * The texts of a language file that a user reads with a word the journal has a name of its own for.
     *
     * @param  ParsedFile  $file
     * @return list<array{int, string}>
     */
    private static function inLanguageFile(ParsedFile $file): array
    {
        $texts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ArrayItem::class) as $item) {
            if (! $item->key instanceof String_ || ! $item->value instanceof String_) {
                continue;
            }

            $isForAgent = self::regexMatch(self::AGENT_KEYS, $item->key->value) === 1;

            $isRefused = self::regexMatch(self::REFUSED_WORDS, $item->value->value) === 1
                || self::regexMatch(self::REFUSED_LABELS, $item->value->value) === 1;

            if (! $isForAgent && $isRefused) {
                $texts[] = [$item->value->getStartLine(), FrontendTextScan::oneLine($item->value->value)];
            }
        }

        return $texts;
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
            return [$line, FrontendTextScan::oneLine($text)];
        }

        return null;
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a second word for a thing is found, and a keyword or a text for an agent is not',
                        ['tests/Fixtures/ScreenTextWords/lang/en/crates.php'],
                        [
                            "8\tOn a local machine",
                            "9\tShipped with the journal",
                            "12\tCompleted",
                            "13\tRetry the crate",
                            "14\tWorkspace",
                            "15\tIts data",
                            "16\tDelete…",
                        ],
                    ),
                ];
            }
        };
    }
}

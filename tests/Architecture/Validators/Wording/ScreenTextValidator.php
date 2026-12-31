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
use Tests\Architecture\Support\TextWords;
use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Architecture\Support\VueText;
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
     * Done for Completed, Try again for a retry and Folder for a workspace; and please, successfully and whoever, which
     * no dashboard writes. A keyword of a script, written in capitals, is none of them.
     */
    private const array REFUSED_WORDS = [
        'local',
        'locally',
        'native',
        'natively',
        'shipped',
        'retry',
        'retried',
        'workspace',
        'Completed',
        'please',
        'successfully',
        'whoever',
        'hand-in',
        'hand-ins',
        'ready-made',
    ];

    /**
     * Homemade phrases that stood on the screens, each with a usual term in its place, such as Timed out for Time ran
     * out, No matches for Nothing found and Rolled back for Everything is as it was.
     */
    private const array REFUSED_PHRASES = [
        ['ships', 'with'],
        ['comes', 'with', 'the', 'journal'],
        ['fit', 'your', 'journal'],
        ['fits', 'your', 'journal'],
        ['fits', 'this', 'journal'],
        ['fits', 'the', 'journal'],
        ['nothing', 'found'],
        ['time', 'ran', 'out'],
        ['took', 'too', 'long'],
        ['for', 'good', TextWords::END],
        ['keeps', 'working'],
        ['the', 'rest', 'works'],
        ['as', 'it', 'was', TextWords::END],
        ['say', 'yes'],
        ['says', 'yes'],
        ['said', 'yes'],
        ['stands', 'around'],
        ['line', 'the', 'same'],
        ['lines', 'the', 'same'],
        ['is', 'no', 'number'],
        ['all', 'fine'],
        ['look', 'now'],
        ['takes', 'no', 'news'],
        ['no', 'updates', 'for'],
    ];

    /**
     * What a label that is half a sentence begins with, such as "It adds" or "Its data".
     */
    private const array HALF_SENTENCE_STARTS = ['It', 'Its', 'They', 'Their'];

    private const int HALF_SENTENCE_WORDS_LIMIT = 3;

    private const string DOTS = '…';

    /**
     * The ends of the keys that name a button.
     */
    private const array BUTTON_KEYS = ['button', 'submit', 'submit_label', 'primary.label'];

    private const int BUTTON_WORDS_LIMIT = 3;

    /**
     * The part of a key that says its text is for an agent.
     */
    private const string AGENT_KEY = 'mcp';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'screen-texts:5';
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
            .'Try again, not retry, and Folder, not workspace. A label is no half sentence such as Its data, and has '
            .'no three dots unless work goes on. Write the term a good dashboard uses, never a phrase of your own such '
            .'as Everything is as it was. Leave out please, successfully and exclamation marks, and give a button '
            .'three words at most.';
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
        $elements = VueTemplateReader::templateOf($source)?->withDescendants() ?? [];
        $texts = [];

        foreach ($elements as $element) {
            foreach ($element->children as $child) {
                $texts[] = $child instanceof VueText ? self::textAt($child->text, $source, $child->start) : null;
            }

            foreach ($element->attributes as $attribute) {
                $texts[] = self::textAt(self::labelOf($attribute), $source, $attribute->start);
            }
        }

        return array_values(array_filter($texts));
    }

    /**
     * The text a label-like attribute writes itself; empty for another attribute and for one that takes its value from
     * the script.
     *
     * @param  VueAttribute  $attribute
     * @return string
     */
    private static function labelOf(VueAttribute $attribute): string
    {
        $labels = explode('|', FrontendTextScan::LABEL_KEYS);

        if ($attribute->value === null || ! in_array($attribute->plainName(), $labels, true)) {
            return '';
        }

        if (! $attribute->isBound()) {
            return $attribute->value;
        }

        $text = trim($attribute->value, "'");

        return $attribute->value === "'{$text}'" && ! str_contains($text, "'") ? $text : '';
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

            $isForAgent = in_array(self::AGENT_KEY, explode('.', $item->key->value), true);
            $words = TextWords::of($item->value->value);
            $isRefused = self::isRefused($words)
                || self::isRefusedLabel($item->value->value, $words)
                || self::isLongButton($item->key->value, $words);

            if (! $isForAgent && $isRefused) {
                $texts[] = [$item->value->getStartLine(), FrontendTextScan::oneLine($item->value->value)];
            }
        }

        return $texts;
    }

    /**
     * Whether a text holds a word or a phrase no screen shows, or an exclamation mark.
     *
     * @param  TextWords  $words
     * @return bool
     */
    private static function isRefused(TextWords $words): bool
    {
        $isCalledOut = static fn (string $word): bool => $word !== '!' && str_ends_with($word, '!');

        return $words->holdsWord(self::REFUSED_WORDS)
            || array_any(self::REFUSED_PHRASES, $words->holdsPhrase(...))
            || array_any($words->words, $isCalledOut);
    }

    /**
     * Whether a text is a label of half a sentence, such as "Its data", or one that ends in three dots without naming
     * what is going on, such as "Delete…" where "Deleting…" is fine.
     *
     * @param  string  $text
     * @param  TextWords  $words
     * @return bool
     */
    private static function isRefusedLabel(string $text, TextWords $words): bool
    {
        $namesOngoingWork = array_any($words->words, static fn (string $word): bool => str_ends_with($word, 'ing'));

        if (str_ends_with($text, self::DOTS) && ! $namesOngoingWork) {
            return true;
        }

        $count = count($words->words);

        return in_array($words->words[0] ?? '', self::HALF_SENTENCE_STARTS, true)
            && $count > 1
            && $count <= self::HALF_SENTENCE_WORDS_LIMIT
            && array_all($words->words, ctype_alnum(?));
    }

    /**
     * Whether a text stands on a button and has more words than a button shows.
     *
     * @param  string  $key
     * @param  TextWords  $words
     * @return bool
     */
    private static function isLongButton(string $key, TextWords $words): bool
    {
        $isButton = array_any(self::BUTTON_KEYS, static fn (string $end): bool => str_ends_with(".{$key}", ".{$end}"));

        return $isButton && $words->count() > self::BUTTON_WORDS_LIMIT;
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
                        'a second word, a homemade phrase and a long button are found, a keyword and an agent text not',
                        ['tests/Fixtures/ScreenTextWords/lang/en/crates.php'],
                        [
                            "8\tOn a local machine",
                            "9\tShipped with the journal",
                            "12\tCompleted",
                            "13\tRetry the crate",
                            "14\tWorkspace",
                            "15\tIts data",
                            "16\tDelete…",
                            "18\tPlease choose a crate",
                            "19\tCrate saved!",
                            "20\tTime ran out",
                            "21\tEverything is as it was",
                            "22\tSave the crate for later",
                        ],
                    ),
                ];
            }
        };
    }
}

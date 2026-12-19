<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Laravel\Mcp\Server\Attributes\Description;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\LanguageFile;
use Tests\Architecture\Support\TranslationCall;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Finds a translation key that is looked up but stands in no language file, and one that stands in a language file but that no code
 * names.
 *
 * @phpstan-type KeyFact array{type: 'known'|'translated'|'named'|'prefix'|'screen'|'parent'|'word', key: string, position: string}
 *
 * @extends CodeValidator<KeyFact>
 */
final readonly class TranslationKeyValidator extends CodeValidator
{
    /**
     * The known.
     */
    private const string KNOWN = 'known';

    /**
     * The translated.
     */
    private const string TRANSLATED = 'translated';

    /**
     * The named.
     */
    private const string NAMED = 'named';

    /**
     * The start of a key whose end is worked out, such as integrations.readiness followed by a status.
     */
    private const string PREFIX = 'prefix';

    /**
     * The prefix a terminal screen looks its texts up under, with the class of the screen.
     */
    private const string SCREEN = 'screen';

    /**
     * The class a terminal screen extends, with the class of the screen.
     */
    private const string PARENT = 'parent';

    /**
     * A word a terminal screen may look a text up by, with the class of the screen.
     */
    private const string WORD = 'word';

    /**
     * The folder of terminal screens, the app's own and a domain's.
     */
    private const string SCREEN_FOLDER = '#/(TerminalMenus|src/Menus)/#';

    /**
     * The shape of a key's start, with its last dot.
     */
    private const string KEY_START = '/^[a-z_]+(\.[a-z0-9_]+)*\.$/';

    /**
     * The shape of a key.
     */
    private const string KEY = '/^[a-z_]+(\.[a-z0-9_]+)+$/';

    /**
     * A lookup in a Vue or TypeScript file, with its key.
     */
    /**
     * A script's look-up of a text by its key, which stands under terminal_texts in the language file of its owner.
     */
    private const string SCRIPT_TRANSLATION = '/\bprint_text ([a-z][a-z0-9_.]*)/';

    /**
     * The start of a key a script ends with a value, such as print_text "install.cluster_step_$stage".
     */
    private const string SCRIPT_KEY_START = '/\bprint_text "([a-z][a-z0-9_.]*)\$/';

    /**
     * The frontend translation.
     */
    private const string FRONTEND_TRANSLATION = '/\btranslate\(\s*["\']([\w.]+)["\']/';

    /**
     * The owners whose texts come with Laravel.
     */
    private const array LARAVEL_OWNERS = ['auth', 'pagination', 'passwords', 'validation'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'translation-keys:6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.php', '*.vue', '*.ts', '*.sh'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('lang'),
            base_path('app'),
            base_path('domain'),
            base_path('resources/js'),
            base_path('install.sh'),
            base_path('update.sh'),
            base_path('installer'),
            base_path('resources/terminal'),
            base_path('domain/Projects/resources/terminal'),
            base_path('domain/Terminals/resources/terminal'),
            base_path('resources/host-scripts'),
            base_path('domain/Projects/resources/host-scripts'),
            base_path('scripts'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (str_ends_with($path, '.test.ts')) {
            return [];
        }

        if (str_ends_with($path, '.sh')) {
            preg_match_all(self::SCRIPT_TRANSLATION, $file->code, $translations);

            preg_match_all(self::SCRIPT_KEY_START, $file->code, $starts);

            return [
                ...array_map(static fn (string $key): array => self::factOf(self::TRANSLATED, "terminal_texts.{$key}", $path), $translations[1]),
                ...array_map(static fn (string $start): array => self::factOf(self::PREFIX, "terminal_texts.{$start}", $path), $starts[1]),
            ];
        }

        if (! str_ends_with($path, '.php')) {
            preg_match_all(self::FRONTEND_TRANSLATION, $file->code, $translations);

            return array_map(self::factOf(self::TRANSLATED, ?, $path), $translations[1]);
        }

        if (str_contains("/{$path}", '/lang/')) {
            $owner = basename($path, '.php');
            $keys = array_keys(LanguageFile::of($file->statements)->texts);

            return array_map(static fn (string $key): array => self::factOf(self::KNOWN, "{$owner}.{$key}", $path), $keys);
        }

        $facts = [
            ...self::screenTextsOf($file, $path),
            ...self::screenWordsOf($file),
            ...self::keyStartsOf($file, $path),
        ];

        foreach (NodeIndex::findInstanceOf($file->statements, String_::class) as $string) {
            if (preg_match(self::KEY, $string->value) === 1) {
                $type = self::isTranslated($string) ? self::TRANSLATED : self::NAMED;

                $facts[] = self::factOf($type, $string->value, "{$path}:{$string->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * The keys without a text and the texts without a use.
     *
     * @param  array<string, list<KeyFact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $positions = [
            self::KNOWN => [],
            self::TRANSLATED => [],
            self::NAMED => [],
            self::PREFIX => [],
            self::SCREEN => [],
            self::PARENT => [],
        ];

        $words = [];

        foreach (array_merge(...array_values($facts)) as ['type' => $type, 'key' => $key, 'position' => $position]) {
            if ($type === self::WORD) {
                $words[$position][] = $key;
            } else {
                $positions[$type][$key] = $position;
            }
        }

        foreach ($positions[self::SCREEN] as $prefix => $screen) {
            foreach (self::inheritedWordsOf($screen, $positions[self::PARENT], $words) as $word) {
                $positions[self::NAMED]["{$prefix}.{$word}"] = $screen;
                $positions[self::NAMED]["{$prefix}.{$word}_line"] = $screen;
            }
        }

        $findings = [];

        foreach (array_diff_key($positions[self::TRANSLATED], $positions[self::KNOWN]) as $key => $position) {
            if (! in_array(explode('.', $key)[0], self::LARAVEL_OWNERS, true)) {
                $findings[] = "{$position}: {$key} stands in no language file";
            }
        }

        foreach (array_diff_key($positions[self::KNOWN], $positions[self::TRANSLATED], $positions[self::NAMED]) as $key => $position) {
            $isUnderPrefix = array_any(array_keys($positions[self::PREFIX]), static fn (string $start): bool => str_starts_with($key, $start));

            if (! $isUnderPrefix) {
                $findings[] = "{$position}: no code looks {$key} up";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * The words of a screen and of every screen it inherits from.
     *
     * @param  string  $screen
     * @param  array<string, string>  $parents
     * @param  array<string, list<string>>  $words
     * @return list<string>
     */
    private static function inheritedWordsOf(string $screen, array $parents, array $words): array
    {
        $found = [];
        $class = $screen;

        while ($class !== null) {
            array_push($found, ...($words[$class] ?? []));

            $class = $parents[$class] ?? null;
        }

        return $found;
    }

    /**
     * The starts of keys in texts whose end is worked out, such as "integrations.readiness.{$this->value}".
     *
     * @param  ParsedFile  $file
     * @param  string  $path
     * @return list<KeyFact>
     */
    private static function keyStartsOf(ParsedFile $file, string $path): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, InterpolatedString::class) as $text) {
            $start = $text->parts[0];

            if ($start instanceof InterpolatedStringPart && preg_match(self::KEY_START, $start->value) === 1) {
                $facts[] = self::factOf(self::PREFIX, $start->value, $path);
            }
        }

        return $facts;
    }

    /**
     * What a terminal screen says that the screens inheriting from it need: its prefix, the class it extends and its words.
     *
     * @param  ParsedFile  $file
     * @return list<KeyFact>
     */
    private static function screenWordsOf(ParsedFile $file): array
    {
        $class = NodeIndex::findInstanceOf($file->statements, Class_::class)[0] ?? null;

        if (preg_match(self::SCREEN_FOLDER, $file->path) !== 1 || $class?->name === null) {
            return [];
        }

        $screen = $class->name->toString();
        $facts = [];

        if ($class->extends !== null) {
            $facts[] = self::factOf(self::PARENT, $screen, $class->extends->getLast());
        }

        foreach (NodeIndex::findInstanceOf([$class], MethodCall::class) as $call) {
            if (self::screenTextNameOf($call) === 'line') {
                $facts[] = self::factOf(self::WORD, 'line', $screen);
            }
        }

        foreach (NodeIndex::findInstanceOf([$class], String_::class) as $text) {
            $isPrefix = $text->getAttribute('parent') instanceof Return_ && preg_match(self::KEY, $text->value) === 1;

            $facts[] = $isPrefix
                ? self::factOf(self::SCREEN, $text->value, $screen)
                : self::factOf(self::WORD, $text->value, $screen);
        }

        return $facts;
    }

    /**
     * The texts a terminal screen looks up by name under the prefix it declares: each text() and item() it calls, and
     * its line when it draws its header().
     *
     * @param  ParsedFile  $file
     * @param  string  $path
     * @return list<KeyFact>
     */
    private static function screenTextsOf(ParsedFile $file, string $path): array
    {
        $prefixes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if ($method->name->toString() === 'textPrefix') {
                foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Return_::class) as $return) {
                    if ($return->expr instanceof String_ && $return->expr->value !== '') {
                        $prefixes[] = $return->expr->value;
                    }
                }
            }
        }

        if ($prefixes === []) {
            return [];
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $name = self::screenTextNameOf($call);

            if ($name !== '') {
                $facts[] = self::factOf(self::TRANSLATED, "{$prefixes[0]}.{$name}", "{$path}:{$call->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * The name of the screen text a call on the screen itself looks up; empty for any other call.
     */
    private static function screenTextNameOf(MethodCall $call): string
    {
        $isCallOnScreen = $call->var instanceof Variable && $call->var->name === 'this';
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';

        if ($isCallOnScreen && $method === 'header') {
            return 'line';
        }

        if ($call->isPartialFunctionApplication()) {
            return '';
        }

        $argument = $call->getArgs()[0]->value ?? null;

        if ($isCallOnScreen && in_array($method, ['text', 'item'], true) && $argument instanceof String_) {
            return $argument->value;
        }

        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give each key that is looked up its text in the language file of its owner, and delete the text of a key no code names.';
    }

    /**
     * One key with what the file does with it; a text of a script is known by its name alone, as a script looks it up.
     *
     * @param  'known'|'translated'|'named'|'prefix'|'screen'|'parent'|'word'  $type
     * @param  string  $key
     * @param  string  $position
     * @return KeyFact
     */
    private static function factOf(string $type, string $key, string $position): array
    {
        return [
            'type' => $type,
            'key' => (string) preg_replace('/^\w+\.(?=terminal_texts\.)/', '', $key),
            'position' => $position,
        ];
    }

    /**
     * Whether the string is the key of a lookup, or the one a tool's description holds.
     */
    private static function isTranslated(String_ $string): bool
    {
        $holder = $string->getAttribute('parent')?->getAttribute('parent');

        if ($holder !== null && TranslationCall::is($holder)) {
            return true;
        }

        return $holder instanceof Attribute && CodebaseTree::resolvedNameOf($holder->name) === Description::class;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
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
                        'a key without a text and a text without a use are found',
                        ['tests/Fixtures/TranslationKeys'],
                        [
                            'tests/Fixtures/TranslationKeys/Notes.php:16: notes.missing stands in no language file',
                            'tests/Fixtures/TranslationKeys/NotesScreen.php:31: notes.screen.gone stands in no language file',
                            'tests/Fixtures/TranslationKeys/lang/en/notes.php: no code looks notes.left_over up',
                            'tests/Fixtures/TranslationKeys/lang/en/notes.php: no code looks notes.pick.oldest up',
                        ],
                    ),
                ];
            }
        };
    }
}

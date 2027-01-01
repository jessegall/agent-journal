<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Illuminate\Support\Str;
use Laravel\Mcp\Server\Attributes\Description;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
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
    private const string KNOWN = 'known';

    private const string TRANSLATED = 'translated';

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
    private const string KEY_START = '/^[a-z_-]+(\.[a-z0-9_]+)*\.$/';

    /**
     * The shape of a key.
     */
    private const string KEY = '/^[a-z_-]+(\.[a-z0-9_]+)+$/';

    /**
     * A script's look-up of a text by its key, which stands under terminal_texts in the language file of its owner.
     */
    private const string SCRIPT_TRANSLATION = '/\bprint_text ([a-z][a-z0-9_.]*)/';

    /**
     * The start of a key a script ends with a value, such as print_text "install.cluster_step_$stage".
     */
    private const string SCRIPT_KEY_START = '/\bprint_text "([a-z][a-z0-9_.]*)\$/';

    /**
     * A key a script hands to a step of its own, such as print_result done menu.requirement_free.
     */
    private const string SCRIPT_NAME = '/(?<=\s)([a-z_]+(?:\.[a-z0-9_]+)+)(?=[\s;]|$)/m';

    /**
     * A lookup in a template, with its key.
     */
    private const string TEMPLATE_TRANSLATION = '/\b__\(\s*["\']([\w.-]+)["\']/';

    /**
     * A lookup in a Vue or TypeScript file, with its key.
     */
    private const string FRONTEND_TRANSLATION = '/\btranslate\(\s*["\']([\w.-]+)["\']/';

    /**
     * A lookup in a Vue or TypeScript file that chooses between two keys.
     */
    private const string FRONTEND_CHOICE = '/\btranslate\([^`,;]*?\?\s*["\']([\w-]+\.[\w.]+)["\']\s*:\s*["\']([\w-]+\.[\w.]+)["\']/';

    /**
     * A text in a Vue or TypeScript file with the shape of a key, such as one a list keeps for later.
     */
    private const string FRONTEND_NAME = '/["\']([a-z_-]+(?:\.[a-z0-9_]+)+)["\']/';

    /**
     * The start of a key a Vue or TypeScript file ends with a value, such as `books.frontend.status.${status}`.
     */
    private const string FRONTEND_KEY_START = '/`([a-z_-]+(?:\.[a-z0-9_]+)*\.)\$\{/';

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
        return 'translation-keys:7';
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
            return self::scriptFactsOf($file->code, $path);
        }

        if (str_ends_with($path, '.blade.php')) {
            preg_match_all(self::TEMPLATE_TRANSLATION, $file->code, $translations);

            return array_map(self::factOf(self::TRANSLATED, ?, $path), $translations[1]);
        }

        if (! str_ends_with($path, '.php')) {
            return self::frontendFactsOf($file->code, $path);
        }

        if (str_contains("/{$path}", '/lang/')) {
            $owner = LanguageFile::keyStartOf($path);
            $language = LanguageFile::of($file->statements);
            $keys = [...array_keys($language->texts), ...array_keys($language->lists)];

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

            if (preg_match(self::KEY_START, $string->value) === 1) {
                $facts[] = self::factOf(self::PREFIX, $string->value, $path);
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

        // No look-up is found by such a key, so it would also count as one no code names.
        foreach (self::withCapital($positions[self::KNOWN]) as $key => $position) {
            $written = Str::snake($key);
            $findings[] = "{$position}: {$key} has a capital; write it with underscores: {$written}";

            unset($positions[self::KNOWN][$key], $positions[self::TRANSLATED][$key], $positions[self::NAMED][$key]);
        }

        foreach (array_diff_key($positions[self::TRANSLATED], $positions[self::KNOWN]) as $key => $position) {
            if (! in_array(explode('.', $key)[0], self::LARAVEL_OWNERS, true)) {
                $findings[] = "{$position}: {$key} stands in no language file";
            }
        }

        foreach (array_diff_key(
            $positions[self::KNOWN],
            $positions[self::TRANSLATED],
            $positions[self::NAMED],
        ) as $key => $position) {
            $isUnderPrefix = array_any(array_keys($positions[self::PREFIX]), str_starts_with($key, ?));

            if (! $isUnderPrefix) {
                $findings[] = "{$position}: no code looks {$key} up";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * The keys a script looks up, names or starts.
     *
     * @param  string  $code
     * @param  string  $path
     * @return list<KeyFact>
     */
    private static function scriptFactsOf(string $code, string $path): array
    {
        preg_match_all(self::SCRIPT_TRANSLATION, $code, $translations);
        preg_match_all(self::SCRIPT_KEY_START, $code, $starts);
        preg_match_all(self::SCRIPT_NAME, $code, $names);

        return [
            ...self::scriptFactsOfType(self::TRANSLATED, $translations[1], $path),
            ...self::scriptFactsOfType(self::PREFIX, $starts[1], $path),
            ...self::scriptFactsOfType(self::NAMED, $names[1], $path),
        ];
    }

    /**
     * The facts of one type for the keys of a script, which stand under terminal_texts.
     *
     * @param  'translated'|'named'|'prefix'  $type
     * @param  list<string>  $keys
     * @param  string  $path
     * @return list<KeyFact>
     */
    private static function scriptFactsOfType(string $type, array $keys, string $path): array
    {
        return array_map(static fn (string $key): array => self::factOf($type, "terminal_texts.{$key}", $path), $keys);
    }

    /**
     * The keys a Vue or TypeScript file looks up, names or starts.
     *
     * @param  string  $code
     * @param  string  $path
     * @return list<KeyFact>
     */
    private static function frontendFactsOf(string $code, string $path): array
    {
        preg_match_all(self::FRONTEND_TRANSLATION, $code, $translations);
        preg_match_all(self::FRONTEND_CHOICE, $code, $choices);
        preg_match_all(self::FRONTEND_NAME, $code, $names);
        preg_match_all(self::FRONTEND_KEY_START, $code, $starts);

        $translated = [...$translations[1], ...$choices[1], ...$choices[2]];

        return [
            ...array_map(self::factOf(self::TRANSLATED, ?, $path), $translated),
            ...array_map(self::factOf(self::NAMED, ?, $path), $names[1]),
            ...array_map(self::factOf(self::PREFIX, ?, $path), $starts[1]),
        ];
    }

    /**
     * The keys with a capital letter, with where each stands.
     *
     * @param  array<string, string>  $positions
     * @return array<string, string>
     */
    private static function withCapital(array $positions): array
    {
        return array_filter(
            $positions,
            static fn (string $key): bool => $key !== Str::lower($key),
            ARRAY_FILTER_USE_KEY,
        );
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

            if (self::isReadByCase($call)) {
                $facts[] = self::factOf(self::PREFIX, "{$prefixes[0]}.", $path);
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
     * Whether the call on the screen looks its text up by the value of an enum, such as `$this->item($answer->value)`.
     */
    private static function isReadByCase(MethodCall $call): bool
    {
        $isCallOnScreen = $call->var instanceof Variable && $call->var->name === 'this';
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';

        if (! $isCallOnScreen || $call->isPartialFunctionApplication() || ! in_array($method, ['text', 'item'], true)) {
            return false;
        }

        $argument = $call->getArgs()[0]->value ?? null;

        return $argument instanceof PropertyFetch
            && $argument->name instanceof Identifier
            && $argument->name->toString() === 'value';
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
            'key' => (string) preg_replace('/^[\w-]+\.(?=terminal_texts\.)/', '', $key),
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
                            'tests/Fixtures/TranslationKeys/lang/en/notes.php: notes.words.openBoard has a capital; write it with underscores: notes.words.open_board',
                        ],
                    ),
                    new FixtureCase(
                        'an owner of two words, a choice of two keys, a key ended with a value and a case are all known',
                        ['tests/Fixtures/TranslationKeyOwners'],
                        [
                            'tests/Fixtures/TranslationKeyOwners/Shelf.vue: book-shelves.frontend.missing stands in no language file',
                            'tests/Fixtures/TranslationKeyOwners/domain/BookShelves/lang/en/book-shelves.php: no code looks book-shelves.left_over up',
                            'tests/Fixtures/TranslationKeyOwners/shelf.blade.php: book-shelves.view.missing stands in no language file',
                        ],
                    ),
                ];
            }
        };
    }
}

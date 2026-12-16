<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Laravel\Mcp\Server\Attributes\Description;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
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
 * @phpstan-type KeyFact array{type: 'known'|'translated'|'named', key: string, position: string}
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
     * The shape of a key.
     */
    private const string KEY = '/^[a-z_]+(\.[a-z0-9_]+)+$/';

    /**
     * A lookup in a Vue or TypeScript file, with its key.
     */
    /**
     * A script's look-up of a text by its key, which stands under terminal_texts in the core language file.
     */
    private const string SCRIPT_TRANSLATION = '/\btext_of ([a-z][a-z0-9_.]*)/';

    /**
     * The frontend translation.
     */
    private const string FRONTEND_TRANSLATION = '/\btranslate\(\s*["\']([\w.]+)["\']/';

    /**
     * The owners whose texts come with Laravel.
     */
    private const array LARAVEL_OWNERS = [
        'auth',
        'pagination',
        'passwords',
        'validation',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'translation-keys:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.vue',
            '*.ts',
            '*.sh',
        ];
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
            base_path('resources/host-scripts'),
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

            return array_map(static fn (string $key): array => self::factOf(self::TRANSLATED, "core.terminal_texts.{$key}", $path), $translations[1]);
        }

        if (! str_ends_with($path, '.php')) {
            preg_match_all(self::FRONTEND_TRANSLATION, $file->code, $translations);

            return array_map(static fn (string $key): array => self::factOf(self::TRANSLATED, $key, $path), $translations[1]);
        }

        if (str_contains("/{$path}", '/lang/')) {
            $owner = basename($path, '.php');
            $keys = array_keys(LanguageFile::of($file->statements)->texts);

            return array_map(static fn (string $key): array => self::factOf(self::KNOWN, "{$owner}.{$key}", $path), $keys);
        }

        $facts = self::screenTextsOf($file, $path);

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
        ];

        foreach (array_merge(...array_values($facts)) as ['type' => $type, 'key' => $key, 'position' => $position]) {
            $positions[$type][$key] = $position;
        }

        $findings = [];

        foreach (array_diff_key($positions[self::TRANSLATED], $positions[self::KNOWN]) as $key => $position) {
            if (! in_array(explode('.', $key)[0], self::LARAVEL_OWNERS, true)) {
                $findings[] = "{$position}: {$key} stands in no language file";
            }
        }

        foreach (array_diff_key($positions[self::KNOWN], $positions[self::TRANSLATED], $positions[self::NAMED]) as $key => $position) {
            $findings[] = "{$position}: no code looks {$key} up";
        }

        sort($findings);

        return $findings;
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

        if ($call->isFirstClassCallable()) {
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
     * One key with what the file does with it.
     *
     * @param  'known'|'translated'|'named'  $type
     * @param  string  $key
     * @param  string  $position
     * @return KeyFact
     */
    private static function factOf(string $type, string $key, string $position): array
    {
        return [
            'type' => $type,
            'key' => $key,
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
                        [
                            'tests/Fixtures/TranslationKeys',
                        ],
                        [
                            'tests/Fixtures/TranslationKeys/Notes.php:16: notes.missing stands in no language file',
                            'tests/Fixtures/TranslationKeys/NotesScreen.php:31: notes.screen.gone stands in no language file',
                            'tests/Fixtures/TranslationKeys/lang/en/notes.php: no code looks notes.left_over up',
                        ],
                    ),
                ];
            }
        };
    }
}

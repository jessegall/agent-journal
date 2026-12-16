<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ComponentScript;
use Tests\Architecture\Support\ScriptSection;
use Tests\Architecture\Support\ScriptStatement;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a value of a component that is worked out in place: a choice inside a choice, or a search over several lines in what a state starts with.
 *
 * @extends CodeValidator<string>
 */
final readonly class InlineValueValidator extends CodeValidator
{
    /**
     * The text.
     */
    private const string TEXT = '~`[^`]*`|"[^"\n]*"~';

    /**
     * A choice inside another: two questions with no comma between them.
     */
    private const string NESTED_CHOICE = '/\s\? [^,;]*\s\? /';

    /**
     * The search.
     */
    private const string SEARCH = '/\.(?:find|findLast|filter|map|reduce)\(/';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'component-values:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/ComponentScript.php'),
            base_path('tests/Architecture/Support/ScriptSection.php'),
            base_path('tests/Architecture/Support/ScriptStatement.php'),
        ];
    }

    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $statements = ComponentScript::of($file->code)->statements ?? [];
        $found = array_filter($statements, self::isWorkedOut(...));

        return array_values(array_map(static fn (ScriptStatement $statement): string => "{$path}:{$statement->line}", $found));
    }

    #[Override]
    public function message(): string
    {
        return 'Give the value a function named for what it gives, such as const method = ref(firstMethod())';
    }

    private static function isWorkedOut(ScriptStatement $statement): bool
    {
        $code = trim((string) preg_replace(self::TEXT, '""', $statement->code));
        $isNested = preg_match(self::NESTED_CHOICE, $code) === 1;
        $isFunction = str_contains(strtok($code, "\n") ?: '', '=> {') || $statement->section->is(ScriptSection::Methods);
        $isSearch = $statement->section->is(ScriptSection::State) && str_contains($code, "\n") && preg_match(self::SEARCH, $code) === 1;

        return $statement->declared() !== [] && ! $isFunction && ($isNested || $isSearch);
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
                        'a choice in a choice and a search in what a state starts with are found, a plain choice and a function are fine',
                        [
                            'tests/Fixtures/ComponentValues/NoteTab.vue',
                        ],
                        [
                            'tests/Fixtures/ComponentValues/NoteTab.vue:13',
                            'tests/Fixtures/ComponentValues/NoteTab.vue:20',
                        ],
                    ),
                ];
            }
        };
    }
}

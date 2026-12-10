<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use ReflectionProperty;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\NameWords;
use Tests\Architecture\Support\ProjectNames;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Prints every distinct word the project's names use, most used first, as "count<TAB>word<TAB>example names", so a
 * word that should not be there can be found and added to tools/refactoring/naming/forbidden-words.txt. It changes no
 * file. The words after its name narrow it: since=<commit> keeps only the words no identifier of that commit's code
 * used, type=<kind> only the names of one kind (method, class, property).
 *
 *   php tools/refactor name-words
 *   php tools/refactor name-words since=<commit> type=method
 */
final class PrintNameWords extends RefactorTool implements TakesArguments
{
    private const int EXAMPLE_COUNT = 3;

    // ----------[ Steps ]----------

    public function __construct(private readonly string $since, private readonly string $type) {}

    public static function fromArguments(array $arguments): static
    {
        $options = [];

        foreach ($arguments as $argument) {
            [$key, $value] = explode('=', $argument, 2) + [1 => ''];
            $options[$key] = $value;
        }

        return new self($options['since'] ?? '', $options['type'] ?? '');
    }

    protected function steps(): array
    {
        return [
            $this->printWords(...),
        ];
    }

    private function printWords(CodebaseTree $tree): void
    {
        $paths = ProjectNames::PROJECT_FOLDERS;
        $names = array_filter(ProjectNames::projectNames($paths), $this->isOfType(...));
        $known = $this->since === '' ? [] : $this->wordsAt($this->since, $paths);
        $namesByWord = [];

        foreach ($names as $declared) {
            foreach (array_unique(NameWords::of($declared->name)) as $word) {
                if (! isset($known[$word])) {
                    $namesByWord[$word][$declared->name] = true;
                }
            }
        }

        uasort($namesByWord, fn (array $first, array $second) => count($second) <=> count($first));

        foreach ($namesByWord as $word => $wordNames) {
            $examples = implode(', ', array_slice(array_keys($wordNames), 0, self::EXAMPLE_COUNT));
            fwrite(STDOUT, count($wordNames)."\t{$word}\t{$examples}\n");
        }
    }

    private function isOfType(DeclaredName $declared): bool
    {
        return $this->type === '' || $declared->declarationType === $this->type;
    }

    /**
     * Every word the identifiers of a commit's code held, from git's own copy of that commit.
     *
     * @param  list<string>  $paths
     * @return array<string, true>
     */
    private function wordsAt(string $commit, array $paths): array
    {
        $identifiers = ProjectNames::commandLines([
            'git',
            'grep',
            '-h',
            '-o',
            '-I',
            '-E',
            '[A-Za-z_][A-Za-z0-9_]{2,}',
            $commit,
            '--',
            ...$paths,
        ]);
        $words = [];

        foreach (array_unique($identifiers) as $identifier) {
            foreach (NameWords::of($identifier) as $word) {
                $words[$word] = true;
            }
        }

        return $words;
    }

    // ----------[ Tests ]----------

    /**
     * The words after the tool's name narrow it: since and type are read, and without them nothing is narrowed. The run
     * itself reads every name of the project, so only its arguments are proven here.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_since_and_type_are_read_from_the_words_after_the_name(): void
            {
                $tool = PrintNameWords::fromArguments(['since=abc123', 'type=method']);

                $this->assertSame('abc123', $this->valueOf($tool, 'since'));
                $this->assertSame('method', $this->valueOf($tool, 'type'));
            }

            public function test_no_words_narrow_nothing(): void
            {
                $tool = PrintNameWords::fromArguments([]);

                $this->assertSame('', $this->valueOf($tool, 'since'));
                $this->assertSame('', $this->valueOf($tool, 'type'));
            }

            public function test_a_word_without_an_equals_sign_is_an_empty_option(): void
            {
                $tool = PrintNameWords::fromArguments(['type']);

                $this->assertSame('', $this->valueOf($tool, 'type'));
            }

            private function valueOf(PrintNameWords $tool, string $property): string
            {
                return new ReflectionProperty(PrintNameWords::class, $property)->getValue($tool);
            }
        };
    }
}

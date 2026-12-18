<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use ReflectionProperty;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\NameWordSplitter;
use Tests\Architecture\Support\ProjectNameReader;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Prints every distinct word the project's names use, most used first, as "count<TAB>word<TAB>example names", to find
 * a word for tools/refactoring/naming/forbidden-words.txt. Since=<commit> keeps only the words that commit's code
 * did not use, and type=<kind> only the names of one kind.
 *
 *   php tools/refactor name-words
 *   php tools/refactor name-words since=<commit> type=method
 */
final class NameWordPrinter extends RefactorTool implements ArgumentReceiver
{
    /**
     * The example count.
     */
    private const int EXAMPLE_COUNT = 3;

    // ----------[ Steps ]----------

    /**
     * @param  Option<string>  $since  the commit whose words are left out; none to print every word
     * @param  Option<string>  $type  the one kind of name to read; none for every kind
     */
    public function __construct(
        private readonly Option $since = new None(),
        private readonly Option $type = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $since = new None();
        $type = new None();

        foreach ($arguments as $argument) {
            $option = explode('=', $argument, 2);
            $value = Option::fromArraysValue($option, 1);

            match ($option[0]) {
                'since' => $since = $value,
                'type' => $type = $value,
                default => null,
            };
        }

        return new self($since, $type);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->printWords(...),
        ];
    }

    /**
     * @return void
     */
    private function printWords(): void
    {
        $paths = ProjectNameReader::PROJECT_FOLDERS;
        $names = array_filter(ProjectNameReader::projectNames($paths), $this->isOfType(...));
        $known = $this->since->map($this->wordsAt(?, $paths))->getOrElse([]);
        $namesByWord = [];

        foreach ($names as $declared) {
            foreach (array_unique(NameWordSplitter::of($declared->name)) as $word) {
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

    /**
     * @param  DeclaredName  $declared
     * @return bool
     */
    private function isOfType(DeclaredName $declared): bool
    {
        foreach ($this->type as $type) {
            return $declared->declarationType === $type;
        }

        return true;
    }

    /**
     * Every word the identifiers of a commit's code held, from git's own copy of that commit.
     *
     * @param  string  $commit
     * @param  list<string>  $paths
     * @return array<string, true>
     */
    private function wordsAt(string $commit, array $paths): array
    {
        $identifiers = ProjectNameReader::commandLines([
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
            foreach (NameWordSplitter::of($identifier) as $word) {
                $words[$word] = true;
            }
        }

        return $words;
    }

    // ----------[ Tests ]----------

    /**
     * The words after the tool's name limit it: since and type are read, and without them nothing is limited. The run
     * itself reads every name of the project, so only its arguments are proven here.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_since_and_type_are_read_from_the_words_after_the_name(): void
            {
                $tool = NameWordPrinter::fromArguments(['since=abc123', 'type=method']);

                $this->assertSame('abc123', $this->valueOf($tool, 'since')->get());
                $this->assertSame('method', $this->valueOf($tool, 'type')->get());
            }

            public function test_no_words_narrow_nothing(): void
            {
                $tool = NameWordPrinter::fromArguments([]);

                $this->assertTrue($this->valueOf($tool, 'since')->isEmpty());
                $this->assertTrue($this->valueOf($tool, 'type')->isEmpty());
            }

            public function test_a_word_without_an_equals_sign_is_an_empty_option(): void
            {
                $tool = NameWordPrinter::fromArguments(['type']);

                $this->assertTrue($this->valueOf($tool, 'type')->isEmpty());
            }

            /**
             * @param  NameWordPrinter  $tool
             * @param  string  $property
             * @return Option<string>
             */
            private function valueOf(NameWordPrinter $tool, string $property): Option
            {
                return new ReflectionProperty(NameWordPrinter::class, $property)->getValue($tool);
            }
        };
    }
}

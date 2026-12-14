<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use ReflectionProperty;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Renames class members and their references, or variables, by the rules in tools/refactoring/naming/renaming-members.md.
 * A rename is `method|property|constant <class> <old> <new>`, `variable <folder|file[:line]> <old> <new>` or
 * `argument <file:line> <old> <new>`, as words or lines of a --list file; `with=<class>,<class>` renames those classes' too.
 */
final class RenameMember extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<list<string>>  $renames
     * @param  list<string>  $with
     */
    public function __construct(private readonly array $renames, private readonly array $with) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $renames = [];
        $words = [];
        $with = [];

        foreach ($arguments as $argument) {
            $line = trim($argument);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'with=')) {
                $named = explode(',', substr($line, 5));

                $with = [
                    ...$with,
                    ...array_map(self::className(...), $named),
                ];
            } elseif (str_contains($line, ' ')) {
                $renames[] = array_values(array_filter(explode(' ', $line), strlen(...)));
            } else {
                $words[] = $line;
            }
        }

        if ($words !== []) {
            $renames[] = $words;
        }

        return new self($renames, $with);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            new RenameMembersStep($this->renames, $this->with, dirname(__DIR__, 5)),
        ];
    }

    /**
     * @param  string  $name
     * @return string
     */
    private static function className(string $name): string
    {
        return ltrim($name, '\\');
    }

    // ----------[ Tests ]----------

    /**
     * How the arguments are read: renames as lines or as words, comments and blanks skipped, and the classes after
     * with= listed without a leading backslash. The step itself reads the whole project and is not run here.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_a_rename_given_as_a_line_is_read_as_its_words(): void
            {
                $tool = RenameMember::fromArguments(['method App\Task cancel abort']);

                $this->assertSame([['method', 'App\Task', 'cancel', 'abort']], $this->property($tool, 'renames'));
                $this->assertSame([], $this->property($tool, 'with'));
            }

            public function test_a_rename_given_as_separate_words_is_one_rename(): void
            {
                $tool = RenameMember::fromArguments(['property', 'App\Task', 'title', 'name']);

                $this->assertSame([['property', 'App\Task', 'title', 'name']], $this->property($tool, 'renames'));
            }

            public function test_comments_and_blank_lines_are_skipped_and_with_lists_classes(): void
            {
                $tool = RenameMember::fromArguments([
                    '# a comment',
                    '',
                    'constant App\Task OPEN STARTED',
                    'with=\App\Plan,App\Phase',
                ]);

                $this->assertSame([['constant', 'App\Task', 'OPEN', 'STARTED']], $this->property($tool, 'renames'));
                $this->assertSame(['App\Plan', 'App\Phase'], $this->property($tool, 'with'));
            }

            private function property(RenameMember $tool, string $name): mixed
            {
                return new ReflectionProperty(RenameMember::class, $name)->getValue($tool);
            }
        };
    }
}

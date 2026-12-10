<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Renames class members and their references, or variables, by the rules in
 * tools/refactoring/naming/renaming-members.md. A rename is `method|property|constant <class> <old> <new>`, `variable <folder|file[:line]> <old> <new>` or
 * `argument <file:line> <old> <new>`, given as words or as lines of a --list file; `with=<class>,<class>` renames the
 * member of those classes as well.
 */
final class RenameMember extends RefactorTool implements TakesArguments
{
    // ----------[ Steps ]----------

    /**
     * @param  list<list<string>>  $renames
     * @param  list<string>  $with
     */
    public function __construct(private readonly array $renames, private readonly array $with) {}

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
                $with = [...$with, ...array_map(self::className(...), $named)];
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

    protected function steps(): array
    {
        return [new RenameMembersStep($this->renames, $this->with, dirname(__DIR__, 4))];
    }

    private static function className(string $name): string
    {
        return ltrim($name, '\\');
    }
}

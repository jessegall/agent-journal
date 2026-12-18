<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CommandRunReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Commands that always go together, which are one action with a command of its own: one that takes the result of the
 * command sent just before it, two about one record sent one after the other, and the same run of commands sent by two
 * methods. A method marked #[SeparateCommands] with its reason is left. Each fault is "file:line<TAB>what".
 *
 * @extends CodeValidator<array{place: string, sign: string, run: string}>
 */
final readonly class JoinedCommandValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'joined-commands:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];
        $relative = substr($file->path, strlen(base_path()) + 1);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            $commands = CommandRunReader::commandsOf($method);

            foreach (self::signsOf($commands) as $sign) {
                $facts[] = [
                    'place' => "{$relative}:{$sign[0]}",
                    'sign' => $sign[1],
                    'run' => '',
                ];
            }

            if (count($commands) >= 2) {
                $facts[] = [
                    'place' => "{$relative}:{$commands[0]['line']}",
                    'sign' => '',
                    'run' => implode(' then ', array_map(self::shortNameOf(...), array_column($commands, 'command'))),
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];
        $locations = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['sign'] !== '') {
                $faults[] = "{$fact['place']}\t{$fact['sign']}";
            }

            if ($fact['run'] !== '') {
                $locations[$fact['run']][] = $fact['place'];
            }
        }

        foreach ($locations as $run => $found) {
            if (count($found) >= 2) {
                foreach ($found as $location) {
                    $faults[] = "{$location}\t{$run} is sent in ".count($found).' places';
                }
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Commands that always go together are one action with a command of its own, such as HandOverNote; '
            .'commands sent apart on purpose carry #[SeparateCommands(\'<reason>\')] on their method.';
    }

    /**
     * The signs in a method's run of commands: one that reads the result of the one before, two about one record.
     *
     * @param  list<array{line: int, command: string, result: string, about: string, reads: list<string>}>  $commands
     * @return list<array{int, string}>
     */
    private static function signsOf(array $commands): array
    {
        $signs = [];

        foreach ($commands as $index => $command) {
            $before = $commands[$index - 1] ?? null;

            if ($before === null) {
                continue;
            }

            $short = self::shortNameOf($command['command']);
            $shortBefore = self::shortNameOf($before['command']);

            if ($before['result'] !== '' && in_array($before['result'], $command['reads'], true)) {
                $signs[] = [
                    $command['line'],
                    "{$short} takes the result of {$shortBefore}",
                ];
            } elseif ($command['about'] !== '' && $command['about'] === $before['about']) {
                $signs[] = [
                    $command['line'],
                    "{$shortBefore} and {$short} are sent about one record",
                ];
            }
        }

        return $signs;
    }

    /**
     * The class's name without its namespace.
     */
    private static function shortNameOf(string $class): string
    {
        return substr($class, (int) strrpos($class, '\\') + 1);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a command on the result before, two about one record and one run in two places are found; a marked method and a branch are not',
                        [
                            'tests/Fixtures/JoinedCommands',
                        ],
                        [
                            "tests/Fixtures/JoinedCommands/ShelfMover.php:21\tMoveShelfCommand takes the result of EmptyShelfCommand",
                            "tests/Fixtures/JoinedCommands/ShelfMover.php:27\tRenameShelfCommand and PaintShelfCommand are sent about one record",
                            "tests/Fixtures/JoinedCommands/ShelfMover.php:33\tRenameShelfCommand and PaintShelfCommand are sent about one record",
                            "tests/Fixtures/JoinedCommands/ShelfMover.php:26\tRenameShelfCommand then PaintShelfCommand is sent in 2 places",
                            "tests/Fixtures/JoinedCommands/ShelfMover.php:32\tRenameShelfCommand then PaintShelfCommand is sent in 2 places",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}

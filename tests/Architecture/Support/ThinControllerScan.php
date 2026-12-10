<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The controller actions that do more than read their resolvers and request, run one command and answer: a branch, a
 * loop or a try in the action, or a second command run, is work that belongs in a command.
 *
 * @extends ArchitectureValidator<array{line: int, method: string, fault: string}>
 */
final readonly class ThinControllerScan extends ArchitectureValidator
{
    private const array CONTROL_FLOW = [
        Stmt\If_::class,
        Stmt\Foreach_::class,
        Stmt\For_::class,
        Stmt\While_::class,
        Stmt\Do_::class,
        Stmt\Switch_::class,
        Stmt\TryCatch::class,
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'thin-controllers-2';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/Controllers/')) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach ($class->getMethods() as $method) {
                if ($method->isPublic() && $method->name->toString() !== '__construct') {
                    $results = [...$results, ...self::faultsOf($method)];
                }
            }
        }

        return $results;
    }

    /**
     * @return list<array{line: int, method: string, fault: string}>
     */
    private static function faultsOf(ClassMethod $method): array
    {
        $body = $method->stmts ?? [];
        $name = $method->name->toString();
        $faults = [];

        foreach (NodeIndex::find($body, self::isControlFlow(...)) as $statement) {
            $faults[] = ['line' => $statement->getStartLine(), 'method' => $name, 'fault' => 'decides in the action'];
        }

        $runs = NodeIndex::find($body, self::isCommandRun(...));

        if (count($runs) > 1) {
            $faults[] = ['line' => $runs[1]->getStartLine(), 'method' => $name, 'fault' => 'runs two commands'];
        }

        return $faults;
    }

    private static function isControlFlow(Node $node): bool
    {
        $insideClosure = $node->getAttribute('parent') instanceof Closure;

        return ! $insideClosure && in_array($node::class, self::CONTROL_FLOW, true);
    }

    private static function isCommandRun(Node $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Identifier && $node->name->toString() === 'run';
    }

    // ----------[ Tests ]----------

    /**
     * A controller action reads its resolvers and request, runs at most one command and answers; any decision or second
     * step is part of a command.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a deciding action and one running two commands are listed', ['tests/Fixtures/ThinControllers', 'tests/Fixtures/ThinControllers/Http/Controllers/NoteController.php'], [['line' => 21, 'method' => 'seal', 'fault' => 'decides in the action'], ['line' => 31, 'method' => 'move', 'fault' => 'runs two commands']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_controller_action_decides_or_runs_two_commands(): void
            {
                $this->assertNoResults($this->projectFaults(), 'Move the decision into a command or a resolver: ');
            }

            public function test_a_deciding_action_and_one_running_two_commands_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/ThinControllers')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Fixtures/ThinControllers/Http/Controllers/NoteController.php:21',
                    'tests/Fixtures/ThinControllers/Http/Controllers/NoteController.php:31',
                ], $locations);
            }

            /**
             * Each controller action in app and the domains that decides or runs two commands, as path::method.
             *
             * @return list<string>
             */
            private function projectFaults(): array
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];
                $actions = array_map(fn (string $fault) => explode("\t", $fault)[1], $this->faultsIn($folders));

                return array_values(array_unique($actions));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(ThinControllerScan::class, $folders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        $faults[] = "{$file}:{$result['line']}\t{$file}::{$result['method']}\t{$result['fault']}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}

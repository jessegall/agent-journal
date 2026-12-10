<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * An abstract method of an abstract class that returns one of the project's enums: each subclass must say what it is
 * by picking from a closed list, at the very point meant to be extended.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class ClosedHookPointScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'closed-hook-points-2';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (! self::isHookPoint($method)) {
                continue;
            }

            foreach (NodeIndex::find(array_filter([$method->returnType]), self::isEnum(...)) as $type) {
                $results[] = ['line' => $type->getStartLine(), 'fault' => 'an abstract method returns an enum, a closed list: let each subclass say it itself'];
            }
        }

        return $results;
    }

    /**
     * Whether the method is one a subclass fills in.
     */
    private static function isHookPoint(ClassMethod $method): bool
    {
        return $method->getAttribute('parent') instanceof Class_ && $method->isAbstract();
    }

    private static function isEnum(Node $node): bool
    {
        return $node instanceof Node\Name\FullyQualified && str_contains($node->toString(), '\\Enums\\');
    }

    // ----------[ Tests ]----------

    /**
     * An abstract method never returns an enum: an abstract class is there to be extended by any domain or plugin, and a
     * subclass that says what it is by picking an enum case picks from a closed list nobody can add to.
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
                return [new FixtureCase('an abstract method returning an enum is listed and an interface parameter and a concrete method are not', ['tests/Deprecated/Fixtures/ClosedHookPoints', 'tests/Deprecated/Fixtures/ClosedHookPoints/NotePages.php'], [['line' => 9, 'fault' => 'an abstract method returns an enum, a closed list: let each subclass say it itself']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_abstract_method_returns_an_enum(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Let each subclass say it itself: ');
            }

            public function test_an_abstract_method_returning_an_enum_is_listed_and_an_interface_parameter_and_a_concrete_method_are_not(): void
            {
                $faults = $this->faultsIn([base_path('tests/Deprecated/Fixtures/ClosedHookPoints')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
                sort($locations);

                $this->assertSame([
                    'tests/Deprecated/Fixtures/ClosedHookPoints/NotePages.php:9',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(ClosedHookPointScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}

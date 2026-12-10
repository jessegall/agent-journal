<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\States\Contracts\StateTypeCatalogue;
use App\Engine\Reflection\Reflector;
use PhpOption\Option;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The methods an interface of a file declares with an Option as their return type, each with its line and name.
 *
 * @extends ArchitectureValidator<array{line: int, method: string}>
 */
final readonly class InterfaceOptionScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'interface-options-1';
    }

    public function collect(ParsedFile $file): array
    {
        $methods = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Interface_::class) as $interface) {
            foreach ($interface->getMethods() as $method) {
                if (self::returnsOption($method)) {
                    $methods[] = ['line' => $method->getStartLine(), 'method' => $method->name->toString()];
                }
            }
        }

        return $methods;
    }

    private static function returnsOption(ClassMethod $method): bool
    {
        $type = $method->returnType instanceof NullableType ? $method->returnType->type : $method->returnType;

        return $type instanceof Name && ltrim($type->toString(), '\\') === Option::class;
    }

    // ----------[ Tests ]----------

    /**
     * A state implements a contract because it has what the contract asks for, so no state contract's method answers with
     * an Option: an instructing state gives its instruction, never perhaps one.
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
                return [new FixtureCase('a contract method that returns an option is caught', ['tests/Deprecated/Fixtures/Architecture/InterfaceOptions', 'tests/Deprecated/Fixtures/Architecture/InterfaceOptions/GivesMaybeText.php'], [['line' => 17, 'method' => 'text']])];
            }

            public function test_no_state_contract_method_returns_an_option(): void
            {
                $contractFiles = $this->contractFilesOfStates();
                $contractFolders = array_values(array_unique(array_map(fn (string $file) => base_path(dirname($file)), $contractFiles)));
                $found = $this->optionMethodsIn($contractFolders);
                $inStateContracts = array_filter($found, fn (string $line) => in_array(strtok($line, ':'), $contractFiles, true));

                $this->assertNoResults(array_values($inStateContracts));
            }

            public function test_a_contract_method_that_returns_an_option_is_caught(): void
            {
                $found = $this->optionMethodsIn([base_path('tests/Deprecated/Fixtures/Architecture/InterfaceOptions')]);

                $this->assertSame(['tests/Deprecated/Fixtures/Architecture/InterfaceOptions/GivesMaybeText.php:17'], self::locationsOf($found));
            }

            /**
             * The files of every interface an agent state implements, as paths from the project's root.
             *
             * @return list<string>
             */
            private function contractFilesOfStates(): array
            {
                $files = [];

                foreach ($this->app->make(StateTypeCatalogue::class)->registry()->types() as $type) {
                    foreach (Reflector::of($type->stateClass)->interfaces() as $contract) {
                        $path = $contract->fileName()->get();
                        $files[] = substr($path, strlen(base_path()) + 1);
                    }
                }

                return array_values(array_unique($files));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function optionMethodsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(InterfaceOptionScan::class, $folders) as $path => $methods) {
                    $file = substr($path, strlen(base_path()) + 1);

                    foreach ($methods as $method) {
                        $found[] = "{$file}:{$method['line']} {$method['method']}";
                    }
                }

                return $found;
            }
        };
    }
}

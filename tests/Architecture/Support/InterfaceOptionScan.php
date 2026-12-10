<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpOption\Option;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The methods an interface of a file declares with an Option as their return type, each with its line and name.
 *
 * @extends ArchitectureValidator<array{line: int, method: string}>
 */
final readonly class InterfaceOptionScan extends ArchitectureValidator
{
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a contract method that returns an option is caught', ['tests/Fixtures/Architecture/InterfaceOptions', 'tests/Fixtures/Architecture/InterfaceOptions/GivesMaybeText.php'], [['line' => 17, 'method' => 'text']])];
    }
}

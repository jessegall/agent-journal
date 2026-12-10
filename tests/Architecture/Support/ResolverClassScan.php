<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every class or interface whose name ends in Resolver, by its full name, outside an Attributes namespace, where the
 * attribute that names a resolver lives.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class ResolverClassScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'resolver-classes-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $pieces = $namespace->name?->getParts() ?? [];

            if (in_array('Attributes', $pieces, true)) {
                continue;
            }

            $types = [
                ...NodeIndex::findInstanceOf($namespace->stmts, Class_::class),
                ...NodeIndex::findInstanceOf($namespace->stmts, Interface_::class),
            ];

            foreach ($types as $type) {
                $name = $type->name?->toString();

                if ($name !== null && str_ends_with($name, 'Resolver')) {
                    $found[] = ['line' => $type->getStartLine(), 'class' => implode('\\', $pieces).'\\'.$name];
                }
            }
        }

        return $found;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a resolver that takes arguments and extends no resolver is named', ['tests/Fixtures/Resolvers'], [['line' => 14, 'class' => 'Tests\Fixtures\Resolvers\LabelResolver'], ['line' => 10, 'class' => 'Tests\Fixtures\Resolvers\TaskByNumberResolver']])];
    }
}

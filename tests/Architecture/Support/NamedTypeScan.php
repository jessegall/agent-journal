<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every class each class names as the type of a property or parameter, or makes a static call on: what
 * HandlerDependenciesTest reads to find the classes a handler uses and the ones that name a resolver.
 *
 * @extends ArchitectureValidator<array{class: string, line: int, type: string}>
 */
final readonly class NamedTypeScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'named-types-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            foreach (NodeIndex::find($class->stmts, self::namesAType(...)) as $node) {
                foreach (self::typeNamesOf($node) as $type) {
                    $found[] = ['class' => $name, 'line' => $node->getStartLine(), 'type' => $type];
                }
            }
        }

        return $found;
    }

    private static function namesAType(Node $node): bool
    {
        return $node instanceof Param || $node instanceof Property || $node instanceof StaticCall;
    }

    /**
     * The class names the node names as a type or calls statically on.
     *
     * @return list<string>
     */
    private static function typeNamesOf(Node $node): array
    {
        $types = self::typeNodesOf($node);
        $names = NodeIndex::findInstanceOf($types, Name::class);

        return array_map(static fn (Name $name) => $name->toString(), $names);
    }

    /**
     * The node's type, or the class a static call is made on.
     *
     * @return list<Node>
     */
    private static function typeNodesOf(Node $node): array
    {
        $type = match (true) {
            $node instanceof StaticCall => $node->class,
            $node instanceof Param, $node instanceof Property => $node->type,
            default => null,
        };

        return $type === null ? [] : [$type];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}

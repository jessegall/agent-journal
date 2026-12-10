<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Domains\Attributes\DependsOn;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Finds a command handler marked #[DependsOn] whose handle() returns a value: such a command may be skipped, so no
 * caller can depend on its answer.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class DependsOnResultScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'depends-on-result-1';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->code, 'DependsOn') || ! str_ends_with($file->path, 'Handler.php')) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');

            if (! self::isMarked($class) || $handle === null || ! self::returnsValue($handle)) {
                continue;
            }

            $findings[] = "{$file->path}:{$handle->getStartLine()} returns a value from a handler marked DependsOn";
        }

        return $findings;
    }

    private static function isMarked(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === DependsOn::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the method declares a return type other than void, or returns a value itself, closures aside.
     */
    private static function returnsValue(ClassMethod $method): bool
    {
        if ($method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'void') {
            return false;
        }

        $returns = NodeIndex::find($method->stmts ?? [], self::isValueReturnOfMethod(...));

        return $returns !== [];
    }

    private static function isValueReturnOfMethod(Node $node): bool
    {
        if (! $node instanceof Return_ || $node->expr === null) {
            return false;
        }

        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Closure || $parent instanceof ArrowFunction) {
                return false;
            }

            if ($parent instanceof ClassMethod) {
                return true;
            }
        }

        return true;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a handler marked depends on returns nothing', ['tests/Deprecated/Fixtures/Architecture/OptionalDomains'], ['tests/Deprecated/Fixtures/Architecture/OptionalDomains/Commands/ValueHandler.php:13 returns a value from a handler marked DependsOn']), new FixtureCase('a marked handler that returns a value is found', ['tests/Deprecated/Fixtures/Architecture/OptionalDomains'], ['tests/Deprecated/Fixtures/Architecture/OptionalDomains/Commands/ValueHandler.php:13 returns a value from a handler marked DependsOn'])];
            }
        };
    }
}

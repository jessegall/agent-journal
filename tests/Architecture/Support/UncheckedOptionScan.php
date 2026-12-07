<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Resolver\Attributes\Optional;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds the optional resolver properties whose option is only ever read with get(): the class never asks whether the
 * record is there, so the resolver is not optional at all.
 *
 * @implements FileScan<string>
 */
final readonly class UncheckedOptionScan implements FileScan
{
    public function key(): string
    {
        return 'unchecked-option-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $found = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (self::optionalPropertiesOf($class) as $property) {
                $calls = self::callsOnOptionOf($finder, $class, $property);

                if ($calls !== [] && array_unique($calls) === ['get']) {
                    $found[] = self::faultOf($property);
                }
            }
        }

        return $found;
    }

    public static function faultOf(string $property): string
    {
        return "\${$property} is optional but only read with get(): drop #[Optional] or ask whether the record is there";
    }

    /**
     * @return list<string>
     */
    private static function optionalPropertiesOf(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');
        $parameters = $constructor === null ? [] : $constructor->params;

        return array_values(array_map(self::nameOf(...), array_filter($parameters, self::isOptional(...))));
    }

    private static function isOptional(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Optional::class) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function nameOf(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
    }

    /**
     * The names of the methods called on the option the property resolves, straight on resolve() or on a variable it
     * was assigned to.
     *
     * @return list<string>
     */
    private static function callsOnOptionOf(NodeFinder $finder, Class_ $class, string $property): array
    {
        $variables = [];

        foreach ($finder->findInstanceOf($class->stmts, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name) && self::resolves($assign->expr, $property)) {
                $variables[] = $assign->var->name;
            }
        }

        $calls = [];

        foreach ($finder->findInstanceOf($class->stmts, MethodCall::class) as $call) {
            $holder = $call->var;
            $isOnVariable = $holder instanceof Variable && in_array($holder->name, $variables, true);

            if ($call->name instanceof Identifier && ($isOnVariable || self::resolves($holder, $property))) {
                $calls[] = $call->name->toString();
            }
        }

        return $calls;
    }

    /**
     * Whether the expression is $this-><property>->resolve().
     */
    private static function resolves(mixed $expression, string $property): bool
    {
        if (! $expression instanceof MethodCall || ! $expression->name instanceof Identifier) {
            return false;
        }

        $holder = $expression->var;
        $isProperty = $holder instanceof PropertyFetch
            && $holder->name instanceof Identifier
            && $holder->name->toString() === $property;

        return $isProperty && $expression->name->toString() === 'resolve';
    }
}

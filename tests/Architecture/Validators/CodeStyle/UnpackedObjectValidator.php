<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ObjectParameterWriter;

/**
 * A private method that every call hands two or more properties of one object, each a parameter of one declared type,
 * where it could take the object and read them itself; properties of $this are left out, since the method reads those.
 *
 * @extends CodeValidator<string>
 */
final readonly class UnpackedObjectValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'unpacked-object:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach (self::unpackingsIn($class) as $unpacking) {
                $faults[] = "{$unpacking['method']->getStartLine()}\t{$unpacking['method']->name}() takes properties of one object";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Hand the method the object and let it read the properties itself. Fix them all with php tools/refactor '
            .'object-parameters --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ObjectParameterWriter();
    }

    /**
     * Each private method of the class that every call hands properties of one object, with the places those fill
     * and the calls; none for a trait, whose private methods the classes using it call too.
     *
     * @param  ClassLike  $class
     * @return list<array{method: ClassMethod, positions: list<int>, calls: list<MethodCall|StaticCall>}>
     */
    public static function unpackingsIn(ClassLike $class): array
    {
        $unpackings = [];

        $private = $class instanceof Trait_
            ? []
            : array_filter($class->getMethods(), static fn (ClassMethod $method): bool => $method->isPrivate());

        $selfCalls = $private === [] ? [] : self::selfCallsIn($class);

        foreach ($private as $method) {
            $calls = $selfCalls[$method->name->toString()] ?? [];
            $positions = $calls === [] ? [] : self::sharedPositions($calls);

            if ($positions !== []) {
                $unpackings[] = [
                    'method' => $method,
                    'positions' => $positions,
                    'calls' => $calls,
                ];
            }
        }

        return $unpackings;
    }

    /**
     * The root variable of a property read, such as command for $command->data->label; none for anything else or $this.
     */
    public static function rootOf(Expr $value): string|null
    {
        $isRead = $value instanceof PropertyFetch || $value instanceof NullsafePropertyFetch;

        if (! $isRead) {
            return null;
        }

        $root = $value->var;

        while ($root instanceof PropertyFetch || $root instanceof NullsafePropertyFetch) {
            $root = $root->var;
        }

        $isNamed = $root instanceof Variable && is_string($root->name) && $root->name !== 'this';

        if ($isNamed) {
            return $root->name;
        }

        return null;
    }

    /**
     * The calls of the class's own methods, on $this, self or static, by the name called.
     *
     * @param  ClassLike  $class
     * @return array<string, list<MethodCall|StaticCall>>
     */
    private static function selfCallsIn(ClassLike $class): array
    {
        $calls = [];

        $candidates = [
            ...NodeIndex::findInstanceOf($class->stmts, MethodCall::class),
            ...NodeIndex::findInstanceOf($class->stmts, StaticCall::class),
        ];

        foreach ($candidates as $call) {

            $isClassCall = $call instanceof MethodCall
                ? $call->var instanceof Variable && $call->var->name === 'this'
                : $call->class instanceof Name && in_array(strtolower($call->class->toString()), [
                    'self',
                    'static',
                ], true);

            if ($call->name instanceof Node\Identifier && $isClassCall && ! $call->isPartialFunctionApplication()) {
                $calls[$call->name->toString()][] = $call;
            }
        }

        return $calls;
    }

    /**
     * The places, two or more, that every call fills with properties of one object; empty when there are none.
     *
     * @param  list<MethodCall|StaticCall>  $calls
     * @return list<int>
     */
    private static function sharedPositions(array $calls): array
    {
        foreach (self::groupsOf($calls[0]) as $positions) {
            if (self::isFilledFromOneObjectByAll($calls, $positions)) {
                return $positions;
            }
        }

        return [];
    }

    /**
     * The places of the call's arguments grouped by the object whose property fills them, two or more each.
     *
     * @param  MethodCall|StaticCall  $call
     * @return list<list<int>>
     */
    private static function groupsOf(MethodCall|StaticCall $call): array
    {
        $groups = [];

        foreach ($call->getArgs() as $position => $argument) {
            $root = $argument->unpack || $argument->name !== null ? null : self::rootOf($argument->value);

            if ($root !== null) {
                $groups[$root][] = $position;
            }
        }

        return array_values(array_filter($groups, static fn (array $positions): bool => count($positions) >= 2));
    }

    /**
     * Whether every call fills all the places with properties of one object.
     *
     * @param  list<MethodCall|StaticCall>  $calls
     * @param  list<int>  $positions
     * @return bool
     */
    private static function isFilledFromOneObjectByAll(array $calls, array $positions): bool
    {
        $types = [];

        foreach ($calls as $call) {
            $roots = [];

            foreach ($positions as $position) {
                $argument = $call->getArgs()[$position] ?? null;

                $roots[] = $argument === null ? null : self::rootOf($argument->value);
            }

            $isOneObject = ! in_array(null, $roots, true) && count(array_unique($roots)) === 1;

            if (! $isOneObject || ! self::readsSameProperties($calls[0], $call, $positions)) {
                return false;
            }

            $types[] = self::declaredTypeAt($call, (string) $roots[0]);
        }

        return ! in_array(null, $types, true) && count(array_unique($types)) === 1;
    }

    /**
     * Whether both calls fill each of the places with the same property of their object.
     *
     * @param  MethodCall|StaticCall  $first
     * @param  MethodCall|StaticCall  $second
     * @param  list<int>  $positions
     * @return bool
     */
    private static function readsSameProperties(
        MethodCall|StaticCall $first,
        MethodCall|StaticCall $second,
        array $positions,
    ): bool {
        foreach ($positions as $position) {
            if (self::propertiesOf($first->getArgs()[$position]->value) !== self::propertiesOf(
                $second->getArgs()[$position]->value,
            )) {
                return false;
            }
        }

        return true;
    }

    /**
     * The names of the properties a read goes through, the last one first.
     *
     * @param  Expr  $read
     * @return list<string|null>
     */
    private static function propertiesOf(Expr $read): array
    {
        $names = [];

        while ($read instanceof PropertyFetch || $read instanceof NullsafePropertyFetch) {
            $names[] = $read->name instanceof Node\Identifier ? $read->name->toString() : null;

            $read = $read->var;
        }

        return $names;
    }

    /**
     * The declared type of the variable at the call, as written: a parameter of the function the call stands in; none
     * for a local variable.
     */
    public static function declaredTypeAt(Node $call, string $name): string|null
    {
        for ($parent = $call->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Node\FunctionLike) {
                foreach ($parent->getParams() as $parameter) {
                    $isNamed = $parameter->var instanceof Variable && $parameter->var->name === $name;

                    if ($isNamed && $parameter->type instanceof Name) {
                        return $parameter->type->getAttribute('resolvedName', $parameter->type)->toString();
                    }
                }

                return null;
            }
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * A private method every call hands two properties of one object is found; one handed properties of $this, or of
     * one object by only some calls, passes.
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
                        'a private method handed properties of one object by every call is found',
                        ['tests/Fixtures/UnpackedObjects/NoteWriter.php'],
                        ["25\tlineOf() takes properties of one object"],
                    ),
                ];
            }
        };
    }
}

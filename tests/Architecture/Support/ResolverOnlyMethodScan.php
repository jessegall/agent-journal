<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What one file declares and calls, for finding a method only one resolver uses: each concrete class with its public
 * methods and the interfaces it implements, and each call on an object with the class that makes it, whether
 * that class is a resolver, and the type of the object when the file says it.
 *
 * @phpstan-type MethodUse array{
 *     kind: string,
 *     owner: string,
 *     method: string,
 *     line: int,
 *     receiver: string,
 *     isResolver: bool,
 *     implements: list<string>,
 *     sharesInternals: bool,
 * }
 *
 * @implements FileScan<MethodUse>
 */
final readonly class ResolverOnlyMethodScan implements FileScan
{
    public function key(): string
    {
        return 'resolver-only-methods-4';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, ClassLike::class) as $class) {
            $owner = $class->namespacedName?->toString() ?? '';

            if ($owner === '') {
                continue;
            }

            $results = [...$results, ...self::declarationsOf($class, $owner), ...self::callsOf($class, $owner)];
        }

        return $results;
    }

    /**
     * @return list<MethodUse>
     */
    private static function declarationsOf(ClassLike $class, string $owner): array
    {
        $isDeclarable = $class instanceof Class_ && ! $class->isAbstract() && ! self::isScoped($class);
        $interfaces = $class instanceof Class_ ? $class->implements : [];
        $implements = array_values(array_map(fn (Name $name): string => $name->toString(), $interfaces));
        $declarations = [];
        $internalUsers = self::internalUsersOf($class);

        foreach ($class->getMethods() as $method) {
            if ($isDeclarable && self::isPublicInstanceMethod($method)) {
                $name = $method->name->toString();
                $sharesInternals = array_any($internalUsers, fn (array $users): bool => isset($users[$name]) && count($users) > 1);
                $declarations[] = [
                    'kind' => 'declares',
                    'owner' => $owner,
                    'method' => $method->name->toString(),
                    'line' => $method->getStartLine(),
                    'receiver' => '',
                    'isResolver' => false,
                    'implements' => $implements,
                    'sharesInternals' => $sharesInternals,
                ];
            }
        }

        return $declarations;
    }

    /**
     * For each private method and constant of the class, the public methods that use it: a public method that shares
     * one with another public method is part of the class's own logic, and moving it would copy or expose that.
     *
     * @return array<string, array<string, true>>
     */
    private static function internalUsersOf(ClassLike $class): array
    {
        $privates = [];

        foreach ($class->getMethods() as $method) {
            if ($method->isPrivate()) {
                $privates['method '.$method->name->toString()] = true;
            }
        }

        foreach ($class->getConstants() as $constants) {
            foreach ($constants->consts as $constant) {
                $privates['constant '.$constant->name->toString()] = true;
            }
        }

        $users = [];

        foreach ($class->getMethods() as $method) {
            if (! $method->isPublic()) {
                continue;
            }

            foreach (self::membersUsedBy($method) as $member) {
                if (isset($privates[$member])) {
                    $users[$member][$method->name->toString()] = true;
                }
            }
        }

        return $users;
    }

    /**
     * The own methods and constants a method names: $this->x(), $this->x(...), self::X and static::X.
     *
     * @return list<string>
     */
    private static function membersUsedBy(ClassMethod $method): array
    {
        $finder = new NodeFinder();
        $members = [];

        foreach ($finder->findInstanceOf((array) $method->stmts, MethodCall::class) as $call) {
            if (self::receiverName($call->var) === 'this' && $call->name instanceof Identifier) {
                $members[] = 'method '.$call->name->toString();
            }
        }

        foreach ($finder->findInstanceOf((array) $method->stmts, ClassConstFetch::class) as $fetch) {
            $isSelf = $fetch->class instanceof Name && in_array($fetch->class->toLowerString(), ['self', 'static'], true);

            if ($isSelf && $fetch->name instanceof Identifier) {
                $members[] = 'constant '.$fetch->name->toString();
            }
        }

        return $members;
    }

    /**
     * Whether the class keeps state for one request, which is the point of the class: its methods stay with it.
     */
    private static function isScoped(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Scoped') {
                    return true;
                }
            }
        }

        return false;
    }

    private static function isPublicInstanceMethod(ClassMethod $method): bool
    {
        $doesAJob = $method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'void';

        $isLanguageHook = str_starts_with($method->name->toString(), '__');

        return $method->isPublic() && ! $method->isStatic() && ! $doesAJob && ! $isLanguageHook;
    }

    /**
     * @return list<MethodUse>
     */
    private static function callsOf(ClassLike $class, string $owner): array
    {
        $finder = new NodeFinder();
        $types = self::dependencyTypesOf($class, $owner);
        $isResolver = $class instanceof Class_ && str_ends_with((string) $class->extends?->getLast(), 'Resolver');
        $calls = [];

        foreach ($finder->findInstanceOf($class->stmts, MethodCall::class) as $call) {
            if (! $call->name instanceof Identifier) {
                continue;
            }

            $calls[] = [
                'kind' => 'calls',
                'owner' => $owner,
                'method' => $call->name->toString(),
                'line' => $call->getStartLine(),
                'receiver' => $types[self::receiverName($call->var)] ?? '',
                'isResolver' => $isResolver,
                'implements' => [],
                'sharesInternals' => false,
            ];
        }

        return $calls;
    }

    /**
     * The class of every property and parameter the class holds, by its name, and of $this.
     *
     * @return array<string, string>
     */
    private static function dependencyTypesOf(ClassLike $class, string $owner): array
    {
        $finder = new NodeFinder();
        $types = ['this' => $owner];

        foreach ($finder->findInstanceOf($class->stmts, Param::class) as $parameter) {
            if ($parameter->type instanceof Name && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $types[$parameter->var->name] = $parameter->type->toString();
            }
        }

        foreach ($finder->findInstanceOf($class->stmts, Property::class) as $property) {
            if ($property->type instanceof Name) {
                $types[$property->props[0]->name->toString()] = $property->type->toString();
            }
        }

        return $types;
    }

    private static function receiverName(Expr $receiver): string
    {
        $isDeclaredProperty = $receiver instanceof PropertyFetch && $receiver->var instanceof Variable
            && $receiver->var->name === 'this';

        if ($isDeclaredProperty && $receiver->name instanceof Identifier) {
            return $receiver->name->toString();
        }

        return $receiver instanceof Variable && is_string($receiver->name) ? $receiver->name : '';
    }
}

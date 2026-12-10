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
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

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
 * @extends ArchitectureValidator<MethodUse>
 */
final readonly class ResolverOnlyMethodScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'resolver-only-methods-4';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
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
        $members = [];

        foreach (NodeIndex::findInstanceOf((array) $method->stmts, MethodCall::class) as $call) {
            if (self::receiverName($call->var) === 'this' && $call->name instanceof Identifier) {
                $members[] = 'method '.$call->name->toString();
            }
        }

        foreach (NodeIndex::findInstanceOf((array) $method->stmts, ClassConstFetch::class) as $fetch) {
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
        $types = self::dependencyTypesOf($class, $owner);
        $isResolver = $class instanceof Class_ && str_ends_with((string) $class->extends?->getLast(), 'Resolver');
        $calls = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, MethodCall::class) as $call) {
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
        $types = ['this' => $owner];

        foreach (NodeIndex::findInstanceOf($class->stmts, Param::class) as $parameter) {
            if ($parameter->type instanceof Name && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $types[$parameter->var->name] = $parameter->type->toString();
            }
        }

        foreach (NodeIndex::findInstanceOf($class->stmts, Property::class) as $property) {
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a method one resolver uses and a class only resolvers use are listed', ['tests/Fixtures/ResolverOnlyMethods', 'tests/Fixtures/ResolverOnlyMethods/NoteList.php'], [['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteList', 'method' => 'titleOf', 'line' => 16, 'receiver' => '', 'isResolver' => false, 'implements' => ['Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue'], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteList', 'method' => 'bodyOf', 'line' => 21, 'receiver' => '', 'isResolver' => false, 'implements' => ['Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue'], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteMailer', 'method' => 'preview', 'line' => 31, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteStat', 'method' => 'wordsIn', 'line' => 39, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'resolve', 'line' => 49, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'titleOf', 'line' => 51, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'preview', 'line' => 51, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteMailer', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'wordsIn', 'line' => 51, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteStat', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'resolve', 'line' => 59, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'bodyOf', 'line' => 61, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'titleOf', 'line' => 61, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'wordsIn', 'line' => 61, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteStat', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\SendNoteHandler', 'method' => 'send', 'line' => 71, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteMailer', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false]])];
    }
}

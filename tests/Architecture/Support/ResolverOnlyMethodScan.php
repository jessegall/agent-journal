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
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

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
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Logic only resolvers use lives with them: a method one resolver alone calls moves into it, and a class whose methods
     * only resolvers call becomes a trait they share. Seams, repositories and scoped classes stay.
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
                return [new FixtureCase('a method one resolver uses and a class only resolvers use are listed', ['tests/Fixtures/ResolverOnlyMethods', 'tests/Fixtures/ResolverOnlyMethods/NoteList.php'], [['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteList', 'method' => 'titleOf', 'line' => 16, 'receiver' => '', 'isResolver' => false, 'implements' => ['Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue'], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteList', 'method' => 'bodyOf', 'line' => 21, 'receiver' => '', 'isResolver' => false, 'implements' => ['Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue'], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteMailer', 'method' => 'preview', 'line' => 31, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteStat', 'method' => 'wordsIn', 'line' => 39, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'resolve', 'line' => 49, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'titleOf', 'line' => 51, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'preview', 'line' => 51, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteMailer', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteTitleResolver', 'method' => 'wordsIn', 'line' => 51, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteStat', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'declares', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'resolve', 'line' => 59, 'receiver' => '', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'bodyOf', 'line' => 61, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'titleOf', 'line' => 61, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteCatalogue', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\NoteBodyResolver', 'method' => 'wordsIn', 'line' => 61, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteStat', 'isResolver' => true, 'implements' => [], 'sharesInternals' => false], ['kind' => 'calls', 'owner' => 'Tests\Fixtures\ResolverOnlyMethods\SendNoteHandler', 'method' => 'send', 'line' => 71, 'receiver' => 'Tests\Fixtures\ResolverOnlyMethods\NoteMailer', 'isResolver' => false, 'implements' => [], 'sharesInternals' => false]])];
            }

            #[TimeLimit(seconds: 20, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_class_outside_http_holds_logic_only_resolvers_use(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Move it to the resolvers that use it: ');
            }

            public function test_a_method_one_resolver_uses_and_a_class_only_resolvers_use_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/ResolverOnlyMethods')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Fixtures/ResolverOnlyMethods/NoteList.php:21',
                    'tests/Fixtures/ResolverOnlyMethods/NoteList.php:31',
                    'tests/Fixtures/ResolverOnlyMethods/NoteList.php:39',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $declared = [];
                $calls = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverOnlyMethodScan::class, $folders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        if ($result['kind'] === 'declares') {
                            $declared[$result['owner']]['file'] = $file;
                            $declared[$result['owner']]['implements'] = $result['implements'];
                            $declared[$result['owner']]['methods'][$result['method']] = $result['line'];
                            $declared[$result['owner']]['shared'][$result['method']] = $result['sharesInternals'];
                        } else {
                            $calls[$result['method']][] = $result;
                        }
                    }
                }

                $faults = [];
                $seams = $this->contractsOfSeveralClasses($declared);

                foreach ($declared as $class => $declaration) {
                    $isSeam = array_intersect($declaration['implements'], $seams) !== [];

                    if ($isSeam || ! $this->isServiceFile($declaration['file'])) {
                        continue;
                    }

                    $faults = [...$faults, ...$this->faultsOf($class, $declaration, $calls)];
                }

                sort($faults);

                return $faults;
            }

            /**
             * @param  array{file: string, implements: list<string>, methods: array<string, int>, shared: array<string, bool>}  $declaration
             * @param  array<string, list<array{owner: string, receiver: string, isResolver: bool}>>  $calls
             * @return list<string>
             */
            private function faultsOf(string $class, array $declaration, array $calls): array
            {
                $types = [$class, ...$declaration['implements']];
                $resolvers = [];
                $faults = [];
                $isResolverLogic = true;

                foreach ($declaration['methods'] as $method => $line) {
                    if ($declaration['shared'][$method]) {
                        $isResolverLogic = false;

                        continue;
                    }

                    $callers = $this->callersOf($method, $types, $calls[$method] ?? []);
                    $isCalledByType = in_array(true, array_map(fn (array $call): bool => $call['receiver'] !== '', $callers), true);

                    if (! $isCalledByType) {
                        continue;
                    }

                    $owners = array_values(array_unique(array_column($callers, 'owner')));
                    $isResolverOnly = ! in_array(false, array_column($callers, 'isResolver'), true);
                    $classOwner = $this->ownerOf($class);
                    $isOneOwner = array_all($owners, fn (string $owner): bool => $this->ownerOf($owner) === $classOwner);

                    if (! $isOneOwner) {
                        $isResolverLogic = false;

                        continue;
                    }

                    if (! $isResolverOnly) {
                        $isResolverLogic = false;

                        continue;
                    }

                    $resolvers = [...$resolvers, ...$owners];

                    if (count($owners) === 1) {
                        $location = "{$declaration['file']}:{$line}";
                        $faults[] = "{$location}\t{$class}::{$method} only {$owners[0]} calls: move it there";
                    }
                }

                $resolvers = array_values(array_unique($resolvers));

                if ($isResolverLogic && $faults === [] && count($resolvers) > 1) {
                    $list = implode(', ', $resolvers);
                    $firstLine = min([...array_values($declaration['methods']), PHP_INT_MAX]);
                    $fault = "{$class} only resolvers use ({$list}): share it as a trait";
                    $faults[] = "{$declaration['file']}:{$firstLine}\t{$fault}";
                }

                return $faults;
            }

            /**
             * The calls of the method on the class, on a contract it implements, or on an object whose type the file does not
             * say, counted as a call on the class so that nothing is moved on a guess.
             *
             * @param  list<string>  $types
             * @param  list<array{owner: string, receiver: string, isResolver: bool}>  $calls
             * @return list<array{owner: string, receiver: string, isResolver: bool}>
             */
            private function callersOf(string $method, array $types, array $calls): array
            {
                return array_values(array_filter(
                    $calls,
                    fn (array $call): bool => $call['receiver'] === '' || in_array($call['receiver'], $types, true),
                ));
            }

            /**
             * The contracts more than one class carries out, such as a domain's class and the core's answer for when the
             * domain is off: a seam between owners, not logic to move.
             *
             * @param  array<string, array{file: string, implements: list<string>, methods: array<string, int>, shared: array<string, bool>}>  $declared
             * @return list<string>
             */
            private function contractsOfSeveralClasses(array $declared): array
            {
                $counts = array_count_values(array_merge(...array_column($declared, 'implements')));

                return array_keys(array_filter($counts, fn (int $count): bool => $count > 1));
            }

            /**
             * The core or the domain a class belongs to: logic moves only within one owner.
             */
            private function ownerOf(string $class): string
            {
                return preg_match('/^Domain\\\\(\w+)\\\\/', $class, $match) === 1 ? $match[1] : 'core';
            }

            /**
             * A class outside HTTP that is no model, value, command, event, listener, state, exception or test, and no
             * repository, which owns the queries of its table whoever asks them.
             */
            private function isServiceFile(string $file): bool
            {
                $types = 'Http|Models|Data|Dtos|Resources|Commands|Events|Listeners|States|Exceptions|Enums|Repositories';

                return preg_match("#/({$types})/#", $file) !== 1;
            }
        };
    }
}

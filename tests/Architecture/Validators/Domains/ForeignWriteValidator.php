<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command handler that writes another domain's records through that domain's API while its command is not #[Atomic],
 * which the command bus refuses when it runs. Each fault is "Handler<TAB>the other domains' writes".
 *
 * @extends CodeValidator<array{name: string, writes: list<string>, calls: list<string>, handles: string, isAtomic: bool}>
 */
final readonly class ForeignWriteValidator extends CodeValidator
{
    /**
     * The class name of a domain's API.
     */
    private const string API_CLASS = '/Api$/';

    /**
     * The attribute of a command whose handler may write through other domains' APIs in its own transaction.
     */
    private const string ATOMIC = 'Atomic';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-write:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->name?->toString() ?? '';

            $isApi = self::regexMatch(self::API_CLASS, $name) === 1;
            $isHandler = HandlerAssertValidator::isHandler($class);
            $isAtomic = self::hasAttribute($class, self::ATOMIC);

            if ($isApi || $isHandler || $isAtomic) {
                $facts[] = [
                    'name' => $name,
                    'writes' => $isApi ? self::writesOf($class) : [],
                    'calls' => $isHandler ? self::apiCallsOf($class) : [],
                    'handles' => $isHandler ? self::handledCommandOf($class) : '',
                    'isAtomic' => $isAtomic,
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $writes = [];

        foreach ($all as $fact) {
            foreach ($fact['writes'] as $method) {
                $writes["{$fact['name']}::{$method}"] = true;
            }
        }

        $atomicCommands = array_column(array_filter($all, self::isAtomicCommand(...)), 'name');
        $faults = [];

        foreach ($all as $fact) {
            $calls = array_filter($fact['calls'], static fn (string $call): bool => isset($writes[$call]));
            $isAtomic = in_array($fact['handles'], $atomicCommands, true);

            if ($calls !== [] && ! $isAtomic) {
                $faults[] = "{$fact['name']}\t".implode(', ', $calls);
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
        return 'Pass the request on as one write of the API of the domain that owns it, and let what follows from it be a '
            .'listener on that domain\'s event.';
    }

    /**
     * Whether the fact is of a command marked Atomic, whose handler may write through other domains' APIs.
     *
     * @param  array{name: string, isAtomic: bool}  $fact
     * @return bool
     */
    private static function isAtomicCommand(array $fact): bool
    {
        return $fact['isAtomic'];
    }

    /**
     * The short name of the command the handler's Handles attribute names; empty when it names none.
     */
    private static function handledCommandOf(Class_ $class): string
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $value = $attribute->args[0]->value ?? null;
                $isHandles = $attribute->name->getLast() === 'Handles';

                if ($isHandles && $value instanceof ClassConstFetch && $value->class instanceof Name) {
                    return $value->class->getLast();
                }
            }
        }

        return '';
    }

    /**
     * Whether the class carries the attribute of the short name.
     */
    private static function hasAttribute(Class_ $class, string $attribute): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $found) {
                if ($found->name->getLast() === $attribute) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The public methods of an API that dispatch a command.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function writesOf(Class_ $class): array
    {
        $writes = array_filter($class->getMethods(), static fn (ClassMethod $method): bool => $method->isPublic() && self::dispatches($method));

        return array_values(array_map(static fn (ClassMethod $method): string => $method->name->toString(), $writes));
    }

    /**
     * Whether the method dispatches.
     */
    private static function dispatches(ClassMethod $method): bool
    {
        $calls = NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class);

        return array_any($calls, static fn (MethodCall $call): bool => $call->name instanceof Identifier && $call->name->name === 'dispatch');
    }

    /**
     * The calls of the APIs the class is given, each as Api::method.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function apiCallsOf(Class_ $class): array
    {
        $apis = self::apisOf($class);
        $calls = [];

        foreach (NodeIndex::findInstanceOf([$class], MethodCall::class) as $call) {
            $isOnProperty = $call->var instanceof PropertyFetch && $call->var->name instanceof Identifier;

            if (! $isOnProperty || ! $call->name instanceof Identifier || ! isset($apis[$call->var->name->name])) {
                continue;
            }

            $calls[] = "{$apis[$call->var->name->name]}::{$call->name->name}";
        }

        return $calls;
    }

    /**
     * The APIs the constructor is given, by the property that holds them.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    private static function apisOf(Class_ $class): array
    {
        $apis = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type->getLast() : '';

            if (self::regexMatch(self::API_CLASS, $type) === 1 && is_string($parameter->var->name ?? null)) {
                $apis[$parameter->var->name] = $type;
            }
        }

        return $apis;
    }

    // ----------[ Tests ]----------

    /**
     * A handler that writes in another domain beside its own work is found.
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
                        'a handler that writes in another domain without being Atomic is found, passing on and creating too; an Atomic command and reading are not',
                        [
                            'tests/Fixtures/ForeignWrites',
                        ],
                        [
                            "CreateLibraryHandler\tReadersApi::create, LettersApi::create",
                            "MoveShelfHandler\tReadersApi::update",
                            "UpdateShelfHandler\tReadersApi::update, LettersApi::create",
                        ],
                    ),
                ];
            }
        };
    }
}

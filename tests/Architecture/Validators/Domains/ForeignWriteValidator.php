<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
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
 * A command handler that writes another domain's records as a consequence of its own work, through that domain's API. It
 * may pass its request on as one such write alone, or make something new out of several new records. Each fault is
 * "Handler<TAB>the other domains' writes".
 *
 * @extends CodeValidator<array{name: string, writes: list<string>, commands: int, calls: list<string>, handles: string, isAtomic: bool}>
 */
final readonly class ForeignWriteValidator extends CodeValidator
{
    /**
     * The class name of a domain's API.
     */
    private const string API_CLASS = '/Api$/';

    /**
     * A handler of something new that other domains' records are part of.
     */
    private const string CREATING_HANDLER = '/^(Create|Start)/';

    /**
     * A write that creates a record or adds one to another.
     */
    private const string CREATING_WRITE = '/::(create|add|start)/';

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
                    'commands' => self::commandCountOf($class),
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

            if ($calls !== [] && ! $isAtomic && ! self::isAllowed($fact['name'], $fact['commands'], $calls)) {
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
     * Whether the handler only passes its request on, or makes its record out of new records alone.
     *
     * @param  string  $handler
     * @param  int  $commands
     * @param  array<int, string>  $writes
     * @return bool
     */
    private static function isAllowed(string $handler, int $commands, array $writes): bool
    {
        $isPassedOn = count($writes) === 1 && $commands === 0;

        $isCreation = self::regexMatch(self::CREATING_HANDLER, $handler) === 1
            && array_all($writes, static fn (string $write): bool => self::regexMatch(self::CREATING_WRITE, $write) === 1);

        return $isPassedOn || $isCreation;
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
     * How many commands the class makes itself.
     */
    private static function commandCountOf(Class_ $class): int
    {
        $creations = NodeIndex::findInstanceOf([$class], New_::class);

        return count(array_filter(
            $creations,
            static fn (New_ $creation): bool => $creation->class instanceof Name && str_ends_with($creation->class->getLast(), 'Command'),
        ));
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
                        'a change that also writes elsewhere is found; passing on, creating a library, an Atomic command and reading are not',
                        [
                            'tests/Fixtures/ForeignWrites',
                        ],
                        [
                            "UpdateShelfHandler\tReadersApi::update, LettersApi::create",
                        ],
                    ),
                ];
            }
        };
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\CommandIdReadWriter;

/**
 * A command handler reads an id its command already carries from the record the bus bound for it: getKey() or ->id on
 * the actor, a target or a child, in handle() or in a private method it hands that record to.
 *
 * @phpstan-type IdRead array{node: Node, parameter: string, method: ClassMethod}
 *
 * @extends CodeValidator<string>
 */
final readonly class CommandIdReadValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-id-read:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (self::boundPropertiesOf($class) as $property => $parameter) {
                $facts[] = "property\t{$class->name}\t{$property}\t{$parameter}";
            }

            $command = self::handledCommandOf($class);

            if ($command === null) {
                continue;
            }

            foreach (self::idReadsIn($class) as $read) {
                $facts[] = "read\t{$command}\t{$read['parameter']}\t{$path}:{$read['node']->getStartLine()}";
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
        $bound = [];
        $reads = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $fields = explode("\t", $fact);

            if ($fields[0] === 'property') {
                $bound["{$fields[1]}\t{$fields[3]}"] = $fields[2];
            } else {
                $reads[] = $fields;
            }
        }

        $findings = [];

        foreach ($reads as [, $command, $parameter, $location]) {
            $property = $bound["{$command}\t{$parameter}"] ?? null;

            if ($property !== null) {
                $findings[] = "{$location}\t\${$parameter} read for {$command}::\${$property}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Read the id from the command, which carries it. Fix them all with php tools/refactor command-id-reads '
            .'--apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new CommandIdReadWriter();
    }

    /**
     * The command properties the bus binds a record for, each with the handle() parameter that record fills: the actor
     * for #[AuthenticatedActor], and for a target or child the property's name without its Id.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    public static function boundPropertiesOf(Class_ $class): array
    {
        $bound = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $role = self::roleOf($parameter);
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

            if ($role === 'actor') {
                $bound[$name] = 'actor';
            } elseif ($role !== null && str_ends_with($name, 'Id')) {
                $bound[$name] = substr($name, 0, -2);
            }
        }

        return $bound;
    }

    /**
     * The short name of the command the class handles, from its #[Handles] attribute; none for any other class.
     */
    public static function handledCommandOf(Class_ $class): string|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $value = $attribute->args[0]->value ?? null;
                $isHandles = $attribute->name->getLast() === 'Handles' && $value instanceof ClassConstFetch;

                if ($isHandles && $value->class instanceof Name) {
                    return $value->class->getLast();
                }
            }
        }

        return null;
    }

    /**
     * Every getKey() or ->id read on a handle() parameter, in handle() or in a private method handle() hands it to, by
     * the handle() parameter it reads.
     *
     * @param  Class_  $class
     * @return list<IdRead>
     */
    public static function idReadsIn(Class_ $class): array
    {
        $handle = $class->getMethod('handle');

        if ($handle === null) {
            return [];
        }

        $reads = [];

        foreach ($handle->params as $parameter) {
            $name = self::nameOf($parameter);

            array_push($reads, ...self::readsOf($handle, $name, $name));

            foreach (self::handedTo($class, $handle, $name) as [$method, $position]) {
                $inner = self::nameOf($method->params[$position]);

                array_push($reads, ...self::readsOf($method, $inner, $name));
            }
        }

        return $reads;
    }

    /**
     * The id reads of the variable in the method, as reads of the handle() parameter it stands for.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @param  string  $parameter
     * @return list<IdRead>
     */
    private static function readsOf(ClassMethod $method, string $variable, string $parameter): array
    {
        $reads = [];

        foreach (NodeIndex::find($method->stmts ?? [], self::isIdRead(...)) as $node) {
            $read = $node instanceof MethodCall ? $node->var : ($node instanceof PropertyFetch ? $node->var : null);

            if ($read instanceof Variable && $read->name === $variable) {
                $reads[] = [
                    'node' => $node,
                    'parameter' => $parameter,
                    'method' => $method,
                ];
            }
        }

        return $reads;
    }

    /**
     * Whether the node reads an id: getKey() or ->id.
     */
    private static function isIdRead(Node $node): bool
    {
        $isGetKey = $node instanceof MethodCall && $node->name instanceof Node\Identifier && $node->name->toString() === 'getKey';
        $isId = $node instanceof PropertyFetch && $node->name instanceof Node\Identifier && $node->name->toString() === 'id';

        return $isGetKey || $isId;
    }

    /**
     * The private methods of the class handle() calls with the parameter, each with the place it fills.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $handle
     * @param  string  $parameter
     * @return list<array{ClassMethod, int}>
     */
    public static function handedTo(Class_ $class, ClassMethod $handle, string $parameter): array
    {
        $handed = [];
        $statements = $handle->stmts ?? [];

        $calls = [
            ...NodeIndex::findInstanceOf($statements, MethodCall::class),
            ...NodeIndex::findInstanceOf($statements, StaticCall::class),
        ];

        foreach ($calls as $call) {
            $method = $call->name instanceof Node\Identifier ? $class->getMethod($call->name->toString()) : null;

            if ($method === null || ! $method->isPrivate() || $call->isPartialFunctionApplication()) {
                continue;
            }

            foreach ($call->getArgs() as $position => $argument) {
                $isParameter = $argument->value instanceof Variable && $argument->value->name === $parameter;

                if ($isParameter && isset($method->params[$position])) {
                    $handed[] = [
                        $method,
                        $position,
                    ];
                }
            }
        }

        return $handed;
    }

    /**
     * What binds a command property: the actor, a target, a child, or nothing.
     */
    private static function roleOf(Param $parameter): string|null
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $role = match ($attribute->name->getLast()) {
                    'AuthenticatedActor' => 'actor',
                    'Target' => 'target',
                    'Child' => 'child',
                    default => null,
                };

                if ($role !== null) {
                    return $role;
                }
            }
        }

        return null;
    }

    /**
     * The parameter's name without its dollar sign.
     */
    public static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A handler that reads the actor's or a target's id from its record, in handle() or a private method, is found;
     * one that reads it from the command passes.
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
                        'an id read from a bound record is found, one read from the command passes',
                        [
                            'tests/Fixtures/CommandIdReads',
                        ],
                        [
                            "tests/Fixtures/CommandIdReads/SendNoteHandler.php:21\t"
                                .'$shelf read for SendNoteCommand::$shelfId',
                            "tests/Fixtures/CommandIdReads/SendNoteHandler.php:31\t"
                                .'$actor read for SendNoteCommand::$authenticatedActorId',
                        ],
                    ),
                ];
            }
        };
    }
}

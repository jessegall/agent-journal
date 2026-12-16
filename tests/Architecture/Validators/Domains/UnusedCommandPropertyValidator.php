<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\UnusedCommandPropertyRemover;

/**
 * A command property its handler never uses (neither takes its bound value nor reads it), and a command whose handler
 * uses its actor without implementing AuthenticatedCommand. A target a child is found under is always used.
 *
 * @extends CodeValidator<string>
 */
final readonly class UnusedCommandPropertyValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The actor interface.
     */
    public const string ACTOR_INTERFACE = 'AuthenticatedCommand';

    /**
     * The missing interface.
     */
    public const string MISSING_INTERFACE = ' implements '.self::ACTOR_INTERFACE;

    /**
     * The trait that holds a command's actor, and the property it holds it in.
     */
    public const string ACTOR_TRAIT = 'HasAuthenticatedActor';

    /**
     * The actor property.
     */
    public const string ACTOR_PROPERTY = 'authenticatedActorId';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'unused-command-property:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return self::factsOf($file->statements);
    }

    /**
     * Every unused property and every command missing the actor interface, across the files.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return self::findingsOf(array_merge([], ...array_values($facts)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Keep only what the handler uses: remove the property, or implement AuthenticatedCommand where the '
            .'handler uses the actor. Fix them all with php tools/refactor unused-command-properties --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new UnusedCommandPropertyRemover();
    }

    /**
     * The facts of one file's commands and handlers, each a tab separated line.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    public static function factsOf(array $statements): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $facts = [
                ...$facts,
                ...self::commandFactsOf($class),
                ...self::handlerFactsOf($class),
            ];
        }

        return $facts;
    }

    /**
     * Whether the class holds its actor through the trait.
     */
    private static function usesActorTrait(Class_ $class): bool
    {
        $traits = array_merge([], ...array_map(static fn (TraitUse $use): array => $use->traits, $class->getTraitUses()));

        return array_any($traits, static fn (Name $trait): bool => $trait->getLast() === self::ACTOR_TRAIT);
    }

    /**
     * The findings the facts of every file give.
     *
     * @param  list<string>  $facts
     * @return list<string>
     */
    public static function findingsOf(array $facts): array
    {
        $items = array_map(static fn (string $fact): array => explode("\t", $fact), $facts);
        $handlers = [];
        $used = [];
        $withChild = [];

        foreach ($items as $item) {
            if ($item[0] === 'property' && $item[3] === 'child') {
                $withChild[$item[1]] = true;
            }

            if ($item[0] === 'handler') {
                $handlers[$item[1]] = $item[2] === '1';
            }

            if ($item[0] === 'uses') {
                $used["{$item[1]}\t{$item[2]}"] = true;
            }
        }

        $findings = [];

        foreach ($items as $item) {
            $isProperty = $item[0] === 'property' && array_key_exists($item[1], $handlers) && ! $handlers[$item[1]];

            $isRootOfChild = $item[0] === 'property' && $item[3] === 'target' && isset($withChild[$item[1]]);

            if ($isProperty && ! $isRootOfChild && ! self::isUsed($used, $item)) {
                $findings[] = "{$item[1]}::\${$item[2]}";
            }

            $isActorCommand = $item[0] === 'property' && $item[3] === 'actor' && $item[5] === '0';

            if ($isActorCommand && array_key_exists($item[1], $handlers) && self::isUsed($used, $item)) {
                $findings[] = $item[1].self::MISSING_INTERFACE;
            }
        }

        sort($findings);

        return array_values(array_unique($findings));
    }

    /**
     * The binding name a command property's value reaches handle() under: actor for the actor, the property's name
     * without its Id or Ids ending for a target or a child, and its type for the Data.
     *
     * @param  array<string, true>  $used
     * @param  list<string>  $item
     * @return bool
     */
    private static function isUsed(array $used, array $item): bool
    {
        [, $command, $name, $role, $type] = $item;

        $bound = match ($role) {
            'actor' => 'name:actor',
            'target', 'child' => 'name:'.self::parameterNameOf($name),
            default => "type:{$type}",
        };

        return isset($used["{$command}\t{$bound}"]) || isset($used["{$command}\tread:{$name}"]);
    }

    /**
     * The handle() parameter a target property fills: its name without the Id or Ids it ends in.
     */
    private static function parameterNameOf(string $property): string
    {
        $name = (string) preg_replace('/Ids$/', 's', $property);

        return (string) preg_replace('/Id$/', '', $name);
    }

    /**
     * A command's facts: each promoted property with what binds it, its type and whether the command implements the
     * actor interface, as "property<TAB>Command<TAB>name<TAB>kind<TAB>type<TAB>implements".
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function commandFactsOf(Class_ $class): array
    {
        $isCommand = $class->name !== null
            && ! $class->isAbstract()
            && $class->extends instanceof Name
            && str_ends_with($class->extends->getLast(), 'Command');

        if (! $isCommand) {
            return [];
        }

        $implements = array_any($class->implements, static fn (Name $name): bool => $name->getLast() === self::ACTOR_INTERFACE);
        $flag = $implements ? '1' : '0';
        $facts = [];

        if (self::usesActorTrait($class)) {
            $property = self::ACTOR_PROPERTY;

            $facts[] = "property\t{$class->name}\t{$property}\tactor\t\t{$flag}";
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
            $type = $parameter->type instanceof Name ? $parameter->type->getLast() : '';
            $role = self::typeOf($parameter);

            $facts[] = "property\t{$class->name}\t{$name}\t{$role}\t{$type}\t{$flag}";
        }

        return $facts;
    }

    /**
     * What binds a command property: the actor, a target, a child, or nothing but its type.
     */
    private static function typeOf(Param $parameter): string
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $role = match ($attribute->name->getLast()) {
                    'Target' => 'target',
                    'Child' => 'child',
                    default => null,
                };

                if ($role !== null) {
                    return $role;
                }
            }
        }

        return 'plain';
    }

    /**
     * A handler's facts: the command it handles and whether it hands the command out of the class, as
     * "handler<TAB>Command<TAB>handsOut", then what it uses of it, as "uses<TAB>Command<TAB>name:x", "type:X" or
     * "read:property".
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function handlerFactsOf(Class_ $class): array
    {
        $command = self::handledCommandOf($class);
        $handle = $class->getMethod('handle');

        if ($command === null || $handle === null) {
            return [];
        }

        $facts = [];

        foreach ($handle->params as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
            $type = $parameter->type instanceof Name ? $parameter->type->getLast() : '';

            $facts[] = "uses\t{$command}\tname:{$name}";
            $facts[] = "uses\t{$command}\ttype:{$type}";
        }

        $handsOut = false;

        foreach ($class->getMethods() as $method) {
            foreach (self::commandNamesIn($method, $command) as $variable) {
                $reads = NodeIndex::find($method->stmts ?? [], static fn (Node $node): bool => self::isReadOf($node, $variable));
                $passes = NodeIndex::find($method->stmts ?? [], static fn (Node $node): bool => self::isSelfCallWith($node, $variable));
                $uses = NodeIndex::find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable && $node->name === $variable);
                $handsOut = $handsOut || count($uses) > count($reads) + count($passes);

                foreach ($reads as $read) {
                    $property = $read instanceof PropertyFetch && $read->name instanceof Identifier ? $read->name->name : '';

                    $facts[] = "uses\t{$command}\tread:{$property}";
                }
            }
        }

        $flag = $handsOut ? '1' : '0';

        return [
            "handler\t{$command}\t{$flag}",
            ...$facts,
        ];
    }

    /**
     * The short name of the command the #[Handles] attribute names; none for a class without it.
     */
    private static function handledCommandOf(Class_ $class): string|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;

                $isHandles = $attribute->name->getLast() === 'Handles'
                    && $argument instanceof ClassConstFetch
                    && $argument->class instanceof Name;

                if ($isHandles) {
                    return $argument->class->getLast();
                }
            }
        }

        return null;
    }

    /**
     * The names of the method's parameters typed as the command.
     *
     * @param  ClassMethod  $method
     * @param  string  $command
     * @return list<string>
     */
    private static function commandNamesIn(ClassMethod $method, string $command): array
    {
        $names = [];

        foreach ($method->params as $parameter) {
            $isCommand = $parameter->type instanceof Name && $parameter->type->getLast() === $command;

            if ($isCommand && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * Whether the node reads a property of the variable.
     *
     * @param  Node  $node
     * @param  string  $variable
     *
     * @phpstan-assert-if-true PropertyFetch $node
     *
     * @return bool
     */
    private static function isReadOf(Node $node, string $variable): bool
    {
        return $node instanceof PropertyFetch
            && $node->var instanceof Variable
            && $node->var->name === $variable
            && $node->name instanceof Identifier;
    }

    /**
     * Whether the node passes the variable to a method of the handler itself.
     */
    private static function isSelfCallWith(Node $node, string $variable): bool
    {
        $isSelfCall = ($node instanceof StaticCall && $node->class instanceof Name && in_array($node->class->toLowerString(), [
            'self',
            'static',
        ], true))
            || ($node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this');

        return $isSelfCall && ! $node->isFirstClassCallable() && array_any(
            $node->getArgs(),
            static fn (Arg $argument): bool => $argument->value instanceof Variable && $argument->value->name === $variable,
        );
    }

    // ----------[ Tests ]----------

    /**
     * An unused command property and a command missing the actor interface are found.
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
                        'an actor id the handler never uses, and a command that uses the actor without the interface, are found',
                        [
                            'tests/Fixtures/UnusedCommandProperties',
                        ],
                        [
                            'LabelShelfCommand implements AuthenticatedCommand',
                            'StockShelfCommand::$authenticatedActorId',
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Nobody chooses who a command runs as: the bus fills the trait HasAuthenticatedActor of an authenticated command with
 * the signed-in actor. Every way round it is a fault, "line<TAB>Class why".
 *
 * @extends CodeValidator<string>
 */
final readonly class AuthenticatedActorValidator extends CodeValidator
{
    /**
     * The interface that gives the signed-in actor, which a handler never reads.
     */
    private const string CURRENT_ACTOR = 'CurrentActor';

    /**
     * The property a class keeps it in.
     */
    private const string CURRENT_PROPERTY = 'current';

    /**
     * The one call a handler may make on it: work another actor does.
     */
    private const string ACTING_AS = 'actingAs';

    /**
     * The interface.
     */
    private const string INTERFACE = 'AuthenticatedCommand';

    /**
     * The authenticated command only one type of actor may run, which counts as the interface.
     */
    private const string SCOPED_INTERFACE = 'ScopedAuthenticatedCommand';

    /**
     * The trait.
     */
    private const string TRAIT = 'HasAuthenticatedActor';

    /**
     * The property.
     */
    private const string PROPERTY = 'authenticatedActorId';

    /**
     * What gives a command its actor, and the one class that may call it.
     */
    private const string BINDING = 'withAuthenticatedActor';

    /**
     * The binder.
     */
    private const string BINDER = 'BindAuthenticatedActorMiddleware';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'authenticated-actor:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $line = $class->getStartLine();
            $name = $class->name?->toString() ?? '';

            foreach (self::faultsOf($class, $name) as $fault) {
                $faults[] = "{$line}\t{$name} {$fault}";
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
        return 'Let the bus give an authenticated command its actor: the command implements AuthenticatedCommand and uses '
            .'HasAuthenticatedActor, and no caller passes an actor. php tools/refactor authenticated-actors --apply takes '
            .'it out of the constructors. Work another actor does runs in CurrentActor::actingAs.';
    }

    /**
     * Why the class goes round the bus.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return list<string>
     */
    private static function faultsOf(Class_ $class, string $name): array
    {
        $isScoped = self::names($class->implements, self::SCOPED_INTERFACE);
        $isAuthenticated = $isScoped || self::names($class->implements, self::INTERFACE);
        $usesTrait = self::names(self::traitsOf($class), self::TRAIT);
        $isHandler = $class->extends?->getLast() === 'CommandHandler';

        $faults = [
            'takes its actor in the constructor' => str_ends_with($name, 'Command') && self::takesActor($class),
            'is authenticated without the trait' => $isAuthenticated && ! $usesTrait,
            'uses the trait without the interface' => $usesTrait && ! $isAuthenticated,
            'reads the current actor instead of the one the bus binds' => $isHandler && self::readsCurrentActor($class),
            'gives a command its actor' => $name !== self::BINDER && self::bindsActor($class),
        ];

        return array_keys(array_filter($faults));
    }

    /**
     * Whether one of the names ends in the class name.
     *
     * @param  array<Name>  $names
     * @param  string  $className
     * @return bool
     */
    private static function names(array $names, string $className): bool
    {
        return array_any($names, static fn (Name $name): bool => $name->getLast() === $className);
    }

    /**
     * The traits the class uses.
     *
     * @param  Class_  $class
     * @return array<Name>
     */
    private static function traitsOf(Class_ $class): array
    {
        $traits = array_map(static fn (TraitUse $use): array => $use->traits, $class->getTraitUses());

        return array_merge([], ...$traits);
    }

    /**
     * Whether the constructor takes the actor the command runs as.
     */
    private static function takesActor(Class_ $class): bool
    {
        $parameters = $class->getMethod('__construct')->params ?? [];

        return array_any($parameters, static fn (Param $parameter): bool => ($parameter->var->name ?? null) === self::PROPERTY);
    }

    /**
     * Whether the class names the current actor and does not only run another actor's work through it.
     */
    private static function readsCurrentActor(Class_ $class): bool
    {
        if (! self::names(NodeIndex::findInstanceOf($class, Name::class), self::CURRENT_ACTOR)) {
            return false;
        }

        $calls = array_filter(
            NodeIndex::findInstanceOf($class, MethodCall::class),
            static fn (MethodCall $call): bool => $call->var instanceof PropertyFetch
                && $call->var->name instanceof Identifier
                && $call->var->name->name === self::CURRENT_PROPERTY,
        );

        return $calls === [] || array_any($calls, static fn (MethodCall $call): bool => ! $call->name instanceof Identifier
            || $call->name->name !== self::ACTING_AS);
    }

    /**
     * Whether the class calls what gives a command its actor.
     */
    private static function bindsActor(Class_ $class): bool
    {
        $calls = NodeIndex::findInstanceOf($class, MethodCall::class);

        return array_any($calls, static fn (MethodCall $call): bool => $call->name instanceof Identifier
            && $call->name->toString() === self::BINDING);
    }

    // ----------[ Tests ]----------

    /**
     * Each way round the bus is found, and a command that leaves its actor to the bus is not.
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
                        'each way round the bus is found, and a command that leaves its actor to the bus is not',
                        [
                            'tests/Fixtures/AuthenticatedActors',
                        ],
                        [
                            "17\tStockShelfCommand takes its actor in the constructor",
                            "17\tStockShelfCommand is authenticated without the trait",
                            "32\tSortShelfCommand uses the trait without the interface",
                            "37\tStockShelfHandler reads the current actor instead of the one the bus binds",
                            "42\tShelfController gives a command its actor",
                        ],
                    ),
                ];
            }
        };
    }
}

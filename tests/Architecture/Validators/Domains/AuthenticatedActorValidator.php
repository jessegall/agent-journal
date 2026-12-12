<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The acting actor reaches a command only through AuthenticatedCommand: a handler that reads the current actor itself,
 * and a command that holds the acting actor's id outside the #[AuthenticatedActor] property, go round it. Each fault
 * is "line<TAB>Class why".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AuthenticatedActorValidator extends ArchitectureValidator
{
    /**
     * The interface that gives the signed-in actor, which a handler never reads.
     */
    private const string CURRENT_ACTOR = 'CurrentActor';

    /**
     * The names a command may give the acting actor's id only on the interface's property.
     */
    private const array ACTOR_PROPERTIES = [
        'authenticatedActorId',
        'actorId',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'authenticated-actor:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $parent = $class->extends?->getLast() ?? '';
            $name = $class->name?->toString() ?? '';

            if ($parent === 'CommandHandler' && self::readsCurrentActor($class)) {
                $faults[] = "{$class->getStartLine()}\t{$name} reads the current actor instead of its command's authenticated actor";
            }

            if (str_ends_with($name, 'Command')) {
                array_push($faults, ...self::unmarkedActorPropertiesOf($class, $name));
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Pass the acting actor only through AuthenticatedCommand: the command implements it and holds '
            .'#[AuthenticatedActor] $authenticatedActorId, and its handler takes the bound actor.';
    }

    /**
     * Whether the class names the current actor anywhere.
     */
    private static function readsCurrentActor(Class_ $class): bool
    {
        $names = NodeIndex::findInstanceOf($class, Name::class);

        return array_filter($names, static fn (Name $name): bool => $name->getLast() === self::CURRENT_ACTOR) !== [];
    }

    /**
     * The faults of a command's promoted parameters that hold the acting actor without the attribute.
     *
     * @return list<string>
     */
    private static function unmarkedActorPropertiesOf(Class_ $class, string $name): array
    {
        $faults = [];

        foreach ($class->getMethod('__construct')?->params ?? [] as $parameter) {
            $property = is_string($parameter->var->name ?? null) ? $parameter->var->name : '';

            if (in_array($property, self::ACTOR_PROPERTIES, true) && ! self::isMarked($parameter)) {
                $faults[] = "{$parameter->getStartLine()}\t{$name} holds \${$property} without #[AuthenticatedActor]";
            }
        }

        return $faults;
    }

    /**
     * Whether the parameter carries the authenticated actor attribute.
     */
    private static function isMarked(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'AuthenticatedActor') {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A handler reading the current actor and a command holding the actor without the attribute are found.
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
                return [
                    new FixtureCase(
                        'a handler reading the current actor and an unmarked actor property are found, and a marked one is not',
                        ['tests/Fixtures/AuthenticatedActors'],
                        [
                            "15\tStockShelfCommand holds \$actorId without #[AuthenticatedActor]",
                            "27\tStockShelfHandler reads the current actor instead of its command's authenticated actor",
                        ],
                    ),
                ];
            }
        };
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An agent or a user handed on together with its own actor: an agent and a user are actors, so the record alone is enough.
 * A method is found by a parameter beside the one it is the actor of, such as $child and $childActor; a call by both of
 * one record, such as $agent and $agent->actorId(). Each fault is "line<TAB>the two names".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandedActorValidator extends CodeValidator
{
    /**
     * The properties and methods of a record that give its actor or the id of its actor.
     */
    private const array ACTOR_READS = ['actor', 'actorId', 'actor_id'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'handed-actor:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FunctionLike::class) as $function) {
            $names = array_map(self::parameterName(...), $function->getParams());

            foreach (array_filter($names, static fn (string $name): bool => in_array("{$name}Actor", $names, true)) as $name) {
                $faults[] = "{$function->getStartLine()}\t\${$name} and \${$name}Actor";
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, CallLike::class) as $call) {
            $arguments = array_filter(
                $call->getRawArgs(),
                static fn (Node $argument): bool => $argument instanceof Arg,
            );
            $values = array_map(self::valueOf(...), $arguments);

            foreach (self::recordsWithActor($values) as $name) {
                $faults[] = "{$call->getStartLine()}\t\${$name} and its actor";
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
        return 'An agent and a user are actors: hand over the record alone, and let the method take it as an Actor or '
            .'read its actorId().';
    }

    /**
     * The name of the parameter.
     */
    private static function parameterName(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * What the argument hands over.
     */
    private static function valueOf(Arg $argument): Node
    {
        return $argument->value;
    }

    /**
     * The names of the variables handed over both as they are and by their actor.
     *
     * @param  array<Node>  $values
     * @return list<string>
     */
    private static function recordsWithActor(array $values): array
    {
        $records = array_map(self::variableName(...), $values);
        $owners = array_map(self::actorOwnerOf(...), $values);

        return array_values(array_unique(array_filter(array_intersect($records, $owners))));
    }

    /**
     * The name of the variable the value is; empty for any other value and for the object itself.
     */
    private static function variableName(Node $value): string
    {
        if ($value instanceof Variable && is_string($value->name) && $value->name !== 'this') {
            return $value->name;
        }

        return '';
    }

    /**
     * The name of the variable whose actor the value reads; empty for any other value.
     */
    private static function actorOwnerOf(Node $value): string
    {
        $isActorRead = ($value instanceof PropertyFetch || $value instanceof MethodCall)
            && $value->name instanceof Identifier && in_array($value->name->toString(), self::ACTOR_READS, true);

        if ($isActorRead) {
            return self::variableName($value->var);
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a method and a call with a record and its own actor are found; a record beside the actor of '
                            .'another one, and a call with the actor alone, are not',
                        ['tests/Fixtures/HandedActor'],
                        ["15\t\$child and \$childActor", "17\t\$child and its actor"],
                    ),
                ];
            }
        };
    }
}

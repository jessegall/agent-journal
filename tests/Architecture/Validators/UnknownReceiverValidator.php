<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Finds each call a handler makes, directly or through what it calls, whose receiver's class the code does not show,
 * when a change has that method name: the walk cannot know whether it reaches the change.
 */
final readonly class UnknownReceiverValidator extends CommandStepGraphValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return self::keyOf('unknown-receiver');
    }

    public function message(): string
    {
        return 'Give the value a declared type, so the walk can tell which change it reaches:';
    }

    /**
     * The finding of a change named call on a receiver the walk cannot type.
     */
    public static function findingOf(string $method, string $call): string
    {
        return "{$method} calls {$call}() on a value whose class it does not show";
    }

    protected function reportOf(array $graph, array $walk): array
    {
        $unknowns = [];

        foreach ($graph['entries'] as $entry) {
            array_push($unknowns, ...self::marksOf($walk, $entry, 'unknown:'));
        }

        $unknowns = array_values(array_unique($unknowns));
        sort($unknowns);

        return $unknowns;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a change two commands reach is found and a yielded one is not (2)', ['tests/Fixtures/CompositeSteps'], ['GuessOrderHandler::handle calls ship() on a value whose class it does not show'])];
            }
        };
    }
}

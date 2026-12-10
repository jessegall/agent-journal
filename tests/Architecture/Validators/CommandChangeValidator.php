<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\ExtractChangeCommands;

/**
 * Finds every model change, a public model method that writes its rows, that more than one command reaches through
 * anything it calls but the commands it yields and the bus.
 */
final readonly class CommandChangeValidator extends CommandStepGraphValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return self::keyOf('command-change');
    }

    public function message(): string
    {
        return 'One command makes each change; every other command yields it, or two that only make it merge '
            .'(.ai/guidelines/composing-commands.md, "An action made of other actions is a composite command"). '
            .'php tools/refactor extract-change-commands --apply moves most into child commands:';
    }

    /**
     * The finding of a change two or more commands make: Order::ship is made by HandOverOrder, ShipOrder.
     *
     * @param  list<string>  $commands
     */
    public static function findingOf(string $change, array $commands): string
    {
        return "{$change} is made by ".implode(', ', $commands);
    }

    protected function reportOf(array $graph, array $walk): array
    {
        $commandsByChange = [];

        foreach ($graph['entries'] as $entry) {
            foreach (self::marksOf($walk, $entry, 'change:') as $change) {
                $commandsByChange[$change][] = self::commandOf($entry);
            }
        }

        $findings = [];

        foreach ($commandsByChange as $change => $commands) {
            if (count($commands) > 1) {
                sort($commands);
                $findings[] = self::findingOf(self::shortNameOf($change), $commands);
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * The tool that fixes what the rule finds.
     */
    public function fixingTool(): RefactorTool|null
    {
        return new ExtractChangeCommands();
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
                return [new FixtureCase('a change two commands reach is found and a yielded one is not (1)', ['tests/Fixtures/CompositeSteps'], ['Order::ship is made by HandOverOrder, ShipOrder', 'Order::unpack is made by HandOverOrder, PackOrder'], leftAfterTool: [CommandChangeValidator::findingOf('Order::ship', ['HandOverOrder', 'ShipOrder']), CommandChangeValidator::findingOf('Order::unpack', ['HandOverOrder', 'PackOrder'])])];
            }
        };
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\CommandStepValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every model change is made by one command: no two command handlers reach the same public model method that writes
 * its rows, whatever they call on the way. A handler that needs the change yields that command; two commands that
 * only make it are one command; commands under different policies yield one child-only command that makes it.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains and walks every handler through all it calls; alone it takes about 5 seconds cold, more beside a parallel run.')]
final class CommandStepsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CompositeSteps';

    private const string FIX = 'One command makes each change; every other command yields it, or two that only make '
        .'it merge (.ai/guidelines/composing-commands.md, "An action made of other actions is a composite command"). '
        .'php tools/refactoring/extract-change-commands.php --apply app domain moves most into child commands:';

    private const string UNKNOWN = 'Give the value a declared type, so the walk can tell which change it reaches:';

    public function test_a_change_two_commands_reach_is_found_and_a_yielded_one_is_not(): void
    {
        $validation = new CommandStepValidator([base_path(self::FIXTURES)]);

        $this->assertSame([
            CommandStepValidator::changeFindingOf('Order::ship', ['HandOverOrder', 'ShipOrder']),
            CommandStepValidator::changeFindingOf('Order::unpack', ['HandOverOrder', 'PackOrder']),
        ], $validation->findings());
        $this->assertSame([
            CommandStepValidator::unknownReceiverOf('GuessOrderHandler::handle', 'ship'),
        ], $validation->unknownReceivers());
    }

    public function test_no_change_is_made_by_two_commands(): void
    {
        $findings = new CommandStepValidator([app_path(), ...DomainFileReader::domainCode()])->findings();

        $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
    }

    public function test_every_call_a_command_makes_shows_its_receivers_class(): void
    {
        $unknowns = new CommandStepValidator([app_path(), ...DomainFileReader::domainCode()])->unknownReceivers();

        $this->assertNoResults($unknowns, self::UNKNOWN."\n".implode("\n", $unknowns));
    }
}

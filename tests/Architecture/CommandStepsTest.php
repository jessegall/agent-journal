<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\CommandStepCheck;
use Tests\Architecture\Support\RaiseCallerScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * An action made of changes other commands already make is a composite: it yields those commands. A command whose
 * handler runs exactly one model transition owns it, and any other handler, listener or state that runs it fails.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of app and the domains and reflects every handler it finds.')]
final class CommandStepsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CompositeSteps';

    private const string FIX = 'Yield the command that makes this change instead of making it by hand '
        .'(.ai/guidelines/composing-commands.md, "An action made of other actions is a composite command"):';

    public function test_a_hand_made_step_is_found_and_a_yielded_one_is_not(): void
    {
        $check = new CommandStepCheck(base_path(), ['Order::ship', 'Order::unpack']);

        $findings = $check->findingsIn([base_path(self::FIXTURES)]);
        $locations = array_map(self::locationOf(...), $findings);

        $this->assertSame([self::FIXTURES.'/Commands/HandOverOrderHandler.php:19'], $locations);
        $this->assertStringContainsString('ShipOrder', $findings[0]);
    }

    public function test_no_code_makes_a_step_a_command_makes(): void
    {
        $check = new CommandStepCheck(base_path(), RaiseCallerScan::migrated(base_path()));
        $findings = $check->findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
    }

    private static function locationOf(string $finding): string
    {
        return strtok($finding, ' ');
    }
}

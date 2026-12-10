<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\CommandChangeValidator;
use Tests\Architecture\Validators\UnknownReceiverValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\ExtractChangeCommands;

/**
 * Every model change is made by one command: no two command handlers reach the same public model method that writes
 * its rows, whatever they call on the way. A handler that needs the change yields that command; two commands that
 * only make it are one command; commands under different policies yield one child-only command that makes it.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains and walks every handler through all it calls; alone it takes about 5 seconds cold, more beside a parallel run.')]
final class CommandStepsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CompositeSteps';

    public function test_a_change_two_commands_reach_is_found_and_a_yielded_one_is_not(): void
    {
        $changes = new CommandChangeValidator();
        $unknowns = new UnknownReceiverValidator();
        $facts = ArchitectureTester::findingsByFile($changes, [base_path(self::FIXTURES)]);

        $this->assertSame([
            CommandChangeValidator::findingOf('Order::ship', ['HandOverOrder', 'ShipOrder']),
            CommandChangeValidator::findingOf('Order::unpack', ['HandOverOrder', 'PackOrder']),
        ], $changes->validate($facts));
        $this->assertSame([
            UnknownReceiverValidator::findingOf('GuessOrderHandler::handle', 'ship'),
        ], $unknowns->validate($facts));
    }

    public function test_the_tool_leaves_the_fixtures_with_the_changes_it_does_not_plan(): void
    {
        $found = self::findingsAfterTool(new ExtractChangeCommands(), CommandChangeValidator::class, [self::FIXTURES]);

        // The tool plans from the call graph of app and the domains, so the fixture handlers keep both findings.
        $this->assertSame([
            CommandChangeValidator::findingOf('Order::ship', ['HandOverOrder', 'ShipOrder']),
            CommandChangeValidator::findingOf('Order::unpack', ['HandOverOrder', 'PackOrder']),
        ], $found);
    }

    public function test_no_change_is_made_by_two_commands(): void
    {
        $findings = ArchitectureTester::findingsOf(CommandChangeValidator::class);

        $message = ArchitectureTester::messageOf(CommandChangeValidator::class);

        $this->assertNoResults($findings, $message."\n".implode("\n", $findings));
    }

    public function test_every_call_a_command_makes_shows_its_receivers_class(): void
    {
        $unknowns = ArchitectureTester::findingsOf(UnknownReceiverValidator::class);

        $message = ArchitectureTester::messageOf(UnknownReceiverValidator::class);

        $this->assertNoResults($unknowns, $message."\n".implode("\n", $unknowns));
    }
}

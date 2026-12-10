<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandParameterOrder;
use Tests\Fixtures\CommandParameterOrder\StartRunCommand;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\CommandParameters;

final class CommandParameterOrderTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandParameterOrder/';

    #[TimeLimit(seconds: 30, reason: 'Reads every command declaration through the scan cache.')]
    public function test_commands_group_their_constructor_parameters(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(CommandParameterOrder::class, $folders);
        $this->assertNoResults(
            array_filter($findings),
            'Order command parameters with php tools/refactor command-parameters --apply.',
        );
    }

    public function test_the_scan_finds_the_unordered_command(): void
    {
        $path = base_path(self::FIXTURES.'StartRunCommand.php');

        $this->assertSame([StartRunCommand::class], ArchitectureTester::findings(new CommandParameterOrder(), [$path]));
    }

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new CommandParameters(), CommandParameterOrder::class, [self::FIXTURES]);

        $this->assertSame([], $found);
    }
}

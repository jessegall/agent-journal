<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RecordIdentityScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It scans PHP source for model, command and event declarations.')]
final class RecordIdentitiesTest extends TestCase
{
    public function test_models_and_payloads_use_typed_identities(): void
    {
        $paths = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(RecordIdentityScan::class, $paths);

        $this->assertNoResults(array_filter($findings));
    }

    public function test_separate_fields_are_reported_on_both_commands_and_events(): void
    {
        $command = base_path('tests/Fixtures/RecordIdentities/SplitRecordCommand.php');
        $event = base_path('tests/Fixtures/RecordIdentities/SplitRecordEvent.php');
        $keyed = base_path('tests/Fixtures/RecordIdentities/SplitTargetCommand.php');
        $findings = ArchitectureTester::findingsByFile(RecordIdentityScan::class, [$command, $event, $keyed]);

        self::assertCount(1, $findings[$command]);
        self::assertCount(1, $findings[$event]);
        self::assertCount(1, $findings[$keyed]);
    }
}

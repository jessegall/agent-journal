<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\RecordIdentityScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It scans PHP source for model, command and event declarations.')]
final class RecordIdentitiesTest extends TestCase
{
    public function test_models_and_payloads_use_typed_identities(): void
    {
        $paths = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ScanCache::findingsInFolders(new RecordIdentityScan(), $paths);

        $this->assertNoResults(array_filter($findings));
    }

    public function test_separate_fields_are_reported_on_both_commands_and_events(): void
    {
        $command = base_path('tests/Fixtures/RecordIdentities/SplitRecordCommand.php');
        $event = base_path('tests/Fixtures/RecordIdentities/SplitRecordEvent.php');
        $keyed = base_path('tests/Fixtures/RecordIdentities/SplitTargetCommand.php');
        $findings = ScanCache::findingsByFile(new RecordIdentityScan(), [$command, $event, $keyed]);

        self::assertCount(1, $findings[$command]);
        self::assertCount(1, $findings[$event]);
        self::assertCount(1, $findings[$keyed]);
    }
}

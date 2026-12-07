<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HandlerStepSpacing;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 60, reason: 'It scans the handlers of the application and domains.')]
final class HandlerStepSpacingTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerSteps';

    public function test_the_formatter_groups_steps_and_preserves_control_statement_spacing(): void
    {
        $folder = base_path(self::FIXTURES);
        $findings = ScanCache::findingsInFolders(new HandlerStepSpacing(), [$folder]);
        $files = array_map(basename(...), array_keys(array_filter($findings)));

        $this->assertSame(['UnformattedHandler.php'], $files);

        $unformatted = ParsedFile::fromPath($folder.'/UnformattedHandler.php');
        $formatted = ParsedFile::fromPath($folder.'/FormattedHandler.php');
        $expected = str_replace('FormattedHandler', 'UnformattedHandler', $formatted->code);

        $this->assertSame($expected, HandlerStepSpacing::formatted($unformatted));
        $this->assertSame($formatted->code, HandlerStepSpacing::formatted($formatted));
    }

    public function test_every_handler_groups_its_steps(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ScanCache::findingsInFolders(new HandlerStepSpacing(), $folders);
        $root = base_path().'/';
        $files = array_map(static fn (string $path) => substr($path, strlen($root)), array_keys(array_filter($findings)));

        $this->assertNoResults($files, 'Run composer lint to group handler steps.');
    }
}

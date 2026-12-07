<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Process\Process;
use Tests\Architecture\Support\NamedIfScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

final class NamedIfTest extends TestCase
{
    private const array UNNAMED_CONDITIONS = [
        '$version !== null && ! ctype_digit($version)',
        'str_contains($version, \'.\')',
        '$version === $previous',
    ];

    private const string REVIEWED_SIGNATURE = 'private function hasVersionSeparator(string $version): bool';

    #[TimeLimit(seconds: 60, reason: 'A cold cache reads PHP source across app and every installed domain.')]
    public function test_every_if_condition_reads_as_one_question(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $findings = ScanCache::findingsInFolders(new NamedIfScan(), $folders);
        $faults = [];

        foreach ($findings as $path => $sites) {
            foreach ($sites as $site) {
                $file = str_replace(base_path().'/', '', $path);
                $faults[] = "{$file}:{$site['line']} {$site['condition']}";
            }
        }

        $this->assertNoResults($faults, 'Use php tools/refactoring/name-if-conditions.php --plan <file>, then --apply <file>.');
    }

    public function test_compound_guards_and_php_calls_are_listed_but_named_questions_pass(): void
    {
        $path = base_path('tests/Fixtures/NamedIf/Release.php');
        $findings = ScanCache::findings(new NamedIfScan(), [$path]);

        $this->assertSame(self::UNNAMED_CONDITIONS, array_column($findings, 'condition'));
    }

    public function test_the_fixer_applies_reviewed_names_with_the_needed_parameters(): void
    {
        $copy = tempnam(sys_get_temp_dir(), 'named-if-');
        $plan = tempnam(sys_get_temp_dir(), 'if-plan-');
        $this->assertIsString($copy);
        $this->assertIsString($plan);

        try {
            copy(base_path('tests/Fixtures/NamedIf/Release.php'), $copy);
            $tool = base_path('tools/refactoring/name-if-conditions.php');
            new Process([PHP_BINARY, $tool, '--plan', $plan, $copy])->mustRun();
            $text = (string) file_get_contents($plan);
            $text = str_replace('hasVersionSubstring', 'hasVersionSeparator', $text);
            file_put_contents($plan, $text);
            new Process([PHP_BINARY, $tool, '--apply', $plan])->mustRun();

            $code = (string) file_get_contents($copy);
            $this->assertStringContainsString('$this->isValidVersion($version)', $code);
            $this->assertStringContainsString(self::REVIEWED_SIGNATURE, $code);
            $this->assertStringContainsString('$this->isVersionEqualToPrevious(', $code);
            $this->assertSame([], ScanCache::findings(new NamedIfScan(), [$copy]));
        } finally {
            unlink($copy);
            unlink($plan);
        }
    }
}

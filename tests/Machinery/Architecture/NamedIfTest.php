<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Symfony\Component\Process\Process;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\NamedIfScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class NamedIfTest extends TestCase
{
    private const array UNNAMED_CONDITIONS = [
        '$version !== null && ! ctype_digit($version)',
        '$version === $previous',
    ];

    #[TimeLimit(seconds: 60, reason: 'A cold cache reads PHP source across app and every installed domain.')]
    public function test_every_if_condition_reads_as_one_question(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(NamedIfScan::class, $folders);
        $faults = [];

        foreach ($findings as $path => $sites) {
            foreach ($sites as $site) {
                $file = str_replace(base_path().'/', '', $path);
                $faults[] = "{$file}:{$site['line']} {$site['condition']}";
            }
        }

        $this->assertNoResults($faults, 'Run php tools/refactor name-if-conditions --in=<folders> for the plan, then --list=<reviewed plan> --apply.');
    }

    public function test_compound_guards_and_comparisons_are_listed_but_named_questions_and_plain_calls_pass(): void
    {
        $path = base_path('tests/Fixtures/NamedIf/Release.php');
        $findings = ArchitectureTester::findings(NamedIfScan::class, [$path]);

        $this->assertSame(self::UNNAMED_CONDITIONS, array_column($findings, 'condition'));
    }

    public function test_the_fixer_applies_reviewed_names_with_the_needed_parameters(): void
    {
        $folder = 'tests/Fixtures/NamedIfApplied';
        $copy = base_path("{$folder}/Release.php");
        $plan = tempnam(sys_get_temp_dir(), 'if-plan-');
        $this->assertIsString($plan);
        mkdir(base_path($folder));

        try {
            copy(base_path('tests/Fixtures/NamedIf/Release.php'), $copy);
            $tool = [PHP_BINARY, base_path('tools/refactor'), 'name-if-conditions', "--in={$folder}"];
            $printed = new Process($tool, base_path())->mustRun()->getOutput();
            $lines = array_filter(explode("\n", $printed), static fn (string $line) => str_starts_with($line, '{'));
            file_put_contents($plan, implode("\n", $lines)."\n");
            new Process([...$tool, "--list={$plan}", '--apply'], base_path())->mustRun();

            $code = (string) file_get_contents($copy);
            $this->assertStringContainsString('$this->isValidVersion($version)', $code);
            $this->assertStringContainsString('$this->isVersionEqualToPrevious(', $code);
            $this->assertSame([], ArchitectureTester::findings(NamedIfScan::class, [$copy]));
        } finally {
            unlink($copy);
            rmdir(base_path($folder));
            unlink($plan);
        }
    }
}

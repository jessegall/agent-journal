<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TrailingNullEdit;
use Tests\Architecture\Support\TrailingNullScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\TrailingNulls;
use Tests\Architecture\TestCase;

/** @phpstan-import-type NullFinding from TrailingNullScan */
final class TrailingNullTest extends TestCase
{
    private const string FIX = 'php tools/refactor trailing-nulls --apply';

    #[TimeLimit(seconds: 20, reason: 'It scans PHP source across app and every installed domain.')]
    public function test_trailing_nullable_parameters_default_to_null_and_callers_omit_trailing_nulls(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(TrailingNullScan::class, $folders);

        $this->assertNoResults($this->faultsIn($findings));
    }

    public function test_only_omittable_null_arguments_and_trailing_nullable_declarations_are_found(): void
    {
        $path = base_path('tests/Fixtures/TrailingNulls/Note.php');
        $findings = ArchitectureTester::findingsByFile(TrailingNullScan::class, [$path]);
        $faults = $this->faultsIn($findings);
        $lines = array_map(static fn (string $fault) => explode(':', $fault)[1], $faults);

        $this->assertSame(['9', '9', '20', '21', '22', '25'], $lines);
    }

    public function test_the_tool_leaves_only_the_calls_no_edit_can_drop(): void
    {
        $found = self::findingsAfterTool(new TrailingNulls(), TrailingNullScan::class, ['tests/Fixtures/TrailingNulls']);
        $editable = array_filter($found, static fn (array $finding) => TrailingNullEdit::editFor($finding) !== null);

        $this->assertSame([], array_values($editable));
    }

    /**
     * @param  array<string, list<NullFinding>>  $findings
     * @return list<string>
     */
    private function faultsIn(array $findings): array
    {
        $faults = [];

        foreach ($findings as $path => $locations) {
            foreach ($locations as $finding) {
                $edit = TrailingNullEdit::editFor($finding);

                if ($edit !== null) {
                    $faults[] = str_replace(base_path().'/', '', $path).":{$finding['line']}: run ".self::FIX;
                }
            }
        }

        return $faults;
    }
}

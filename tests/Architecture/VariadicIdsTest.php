<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\VariadicIdsScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class VariadicIdsTest extends TestCase
{
    private const string ADVICE = 'Take ids as array|string ...$ids and flatten them with IdList::flatten: '
        .'php tools/refactoring/variadic-ids.php --apply <paths>';

    #[TimeLimit(seconds: 20, reason: 'It scans PHP source across app and every installed domain.')]
    public function test_every_method_takes_its_ids_variadic(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(VariadicIdsScan::class, $folders) as $path => $lines) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($lines as $line) {
                $faults[] = "{$relative}:{$line}";
            }
        }

        $this->assertNoResults($faults, self::ADVICE);
    }

    public function test_a_plain_list_and_a_variadic_of_only_strings_are_found(): void
    {
        $path = base_path('tests/Fixtures/VariadicIds/Ledger.php');
        $findings = ArchitectureTester::findingsByFile(VariadicIdsScan::class, [$path]);
        $methods = array_map(static fn (string $finding) => explode(' ', $finding)[1], $findings[$path]);

        $this->assertSame(['plainList', 'listOrOne', 'variadicStrings'], $methods);
    }
}

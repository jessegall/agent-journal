<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\FrontendInventedValueScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class FrontendInventedValuesTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'Reads TypeScript and Vue scripts across the Core and domain frontends.')]
    public function test_the_frontend_does_not_invent_server_values(): void
    {
        $domains = DomainFileReader::domainFolders('resources/js');
        $scripts = Finder::create()->files()->in([resource_path('js'), ...$domains])
            ->name(['*.ts', '*.vue'])
            ->notName(['*.test.ts', '*.spec.ts', '*.d.ts', '*Testing.ts'])
            ->exclude(['generated', 'routes', 'actions', 'wayfinder', 'testing'])
            ->sortByName();
        $files = array_map(fn ($script) => $script->getPathname(), iterator_to_array($scripts, false));

        $this->assertNoResults(self::scan($files));
    }

    public function test_empty_literals_constructed_values_and_casts_are_reported(): void
    {
        $fixture = 'tests/Fixtures/FrontendInventedValues/Facts.ts';
        $findings = explode("\n", self::scan([base_path($fixture)]));

        $this->assertSame(
            array_map(fn (int $line) => "{$fixture}:{$line}", range(4, 10)),
            array_map(fn (string $finding) => explode("\t", $finding, 2)[0], $findings),
        );
    }

    /** @param list<string> $files */
    private static function scan(array $files): string
    {
        $findings = ArchitectureTester::findingsByFile(new FrontendInventedValueScan($files), $files);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}

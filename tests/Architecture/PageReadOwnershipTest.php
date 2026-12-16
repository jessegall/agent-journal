<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Support\PageReadOwnershipScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A read outside Inertia's visits reaches a declared shared lookup route; what a page owns it selects as its prop.
 */
final class PageReadOwnershipTest extends TestCase
{
    /**
     * The fixtures.
     */
    private const string FIXTURES = 'tests/Fixtures/NativeDelivery/Reads';

    #[TimeLimit(seconds: 20, reason: 'It parses Vue and TypeScript in core and domains.')]
    public function test_every_native_page_read_reaches_a_declared_shared_route(): void
    {
        $domains = DomainFileReader::domainFolders('resources/js');

        $scripts = Finder::create()->files()->in([resource_path('js'), ...$domains])
            ->name(['*.ts', '*.vue'])
            ->notName(['*.test.ts', '*.spec.ts', '*.d.ts'])
            ->exclude(['generated', 'routes', 'actions', 'wayfinder', 'testing']);

        $paths = array_map(fn ($script) => $script->getPathname(), iterator_to_array($scripts, false));

        $this->assertNoResults(self::scan($paths));
    }

    public function test_a_read_of_a_page_route_or_a_written_address_is_reported_and_a_shared_route_is_not(): void
    {
        $findings = self::scan([
            base_path(self::FIXTURES.'/SharedLookup.vue'),
            base_path(self::FIXTURES.'/SinglePage.vue'),
            base_path(self::FIXTURES.'/WrittenAddress.ts'),
        ]);

        $locations = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

        $this->assertSame([self::FIXTURES.'/SinglePage.vue:8', self::FIXTURES.'/WrittenAddress.ts:4'], $locations);
    }

    /** @param list<string> $paths */
    private static function scan(array $paths): string
    {
        $findings = CodeValidatorRegistry::findingsByFile(new PageReadOwnershipScan($paths), $paths);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\FrontendFileList;
use Tests\Architecture\Support\RawNavigationScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class RawNavigationTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It scans frontend sources in the core and its domains.')]
    public function test_pages_navigate_and_reload_through_inertia(): void
    {
        $files = new FrontendFileList(base_path());
        $paths = $files->paths(['js', 'ts', 'vue']);
        $sources = [];

        foreach ($paths as $path) {
            if ($this->isApplicationSource($path)) {
                $sources[] = $path;
            }
        }

        $findings = $this->findingsIn($sources);

        $this->assertNoResults($findings);
    }

    public function test_browser_writes_and_calls_are_reported_but_reads_are_allowed(): void
    {
        $fixture = 'tests/Fixtures/RawNavigation';
        $script = "{$fixture}/Visit.ts";
        $component = "{$fixture}/Visit.vue";
        $paths = [base_path($script), base_path($component)];
        $findings = $this->findingsIn($paths);
        $locations = self::locationsOf($findings);

        $this->assertSame(
            ["{$script}:8", "{$script}:9", "{$script}:10", "{$script}:11", "{$script}:12",
                "{$script}:13", "{$script}:14", "{$script}:15", "{$component}:3", "{$component}:7"],
            $locations,
        );
    }

    private function isApplicationSource(string $path): bool
    {
        return ! str_contains($path, '/resources/js/framework/')
            && ! str_contains($path, '/resources/js/generated/')
            && ! str_ends_with($path, '.test.ts')
            && ! str_ends_with($path, '.test.js');
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function findingsIn(array $paths): array
    {
        $findings = [];
        $prefix = base_path().'/';
        $linesByFile = ArchitectureTester::findingsByFile(RawNavigationScan::class, $paths);

        foreach ($linesByFile as $source => $lines) {
            $path = str_replace($prefix, '', $source);

            foreach ($lines as $line) {
                $findings[] = "{$path}:{$line} Use an Inertia link, visit or partial reload.";
            }
        }

        return $findings;
    }
}

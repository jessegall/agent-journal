<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageComponentFileScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class PageComponentPathsTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It scans the page files of the app and its domains.')]
    public function test_every_component_named_by_a_page_exists(): void
    {
        $folders = [app_path('Http/Pages'), app_path('Http/Layouts'), ...DomainFileReader::domainCode()];
        $faults = $this->missingComponentsIn($folders);

        $this->assertNoResults($faults);
    }

    public function test_missing_page_and_panel_paths_are_reported(): void
    {
        $fixture = 'tests/Fixtures/PageComponentPaths';
        $folders = [base_path($fixture)];
        $faults = $this->missingComponentsIn($folders);
        $locations = self::locationsOf($faults);

        $this->assertSame(["{$fixture}/Http/Pages/NotePage.php:9", "{$fixture}/Http/Pages/NotePage.php:15"], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function missingComponentsIn(array $folders): array
    {
        $faults = [];
        $prefix = base_path().'/';
        $componentsByFile = ArchitectureTester::findingsInFolders(PageComponentFileScan::class, $folders);

        foreach ($componentsByFile as $path => $components) {
            $pageFile = str_replace($prefix, '', $path);

            foreach ($components as $component) {
                if (is_file($component['component'])) {
                    continue;
                }

                $componentFile = str_replace($prefix, '', $component['component']);
                $faults[] = "{$pageFile}:{$component['line']} names a missing Vue file at {$componentFile}";
            }
        }

        return $faults;
    }
}

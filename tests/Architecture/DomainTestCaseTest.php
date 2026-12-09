<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Reflection\Reflector;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase as BaseTestCase;

/**
 * Each domain with machinery tests has its own TestCase, Domain\<Name>\Tests\TestCase extending the shared
 * Tests\TestCase, and every machinery test of the domain extends it; a unit test may stay on PHPUnit's own TestCase.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class DomainTestCaseTest extends TestCase
{
    public function test_every_domain_machinery_test_extends_its_domains_test_case(): void
    {
        $wrong = [];

        foreach (DomainFileReader::domainFolders('tests/Machinery') as $folder) {
            $domain = basename(dirname($folder, 2));
            $base = "Domain\\{$domain}\\Tests\\TestCase";

            if (! Reflector::factory()->isSubclassOf($base, BaseTestCase::class)) {
                $wrong[] = "{$domain} has machinery tests but no {$base} extending Tests\\TestCase";

                continue;
            }

            foreach ($this->machineryTestClassesIn($folder, "Domain\\{$domain}\\Tests\\Machinery") as $class) {
                if (! Reflector::factory()->isSubclassOf($class, $base)) {
                    $wrong[] = "{$class} does not extend {$base}";
                }
            }
        }

        $this->assertSame([], $wrong);
    }

    /**
     * @return list<string>
     */
    private function machineryTestClassesIn(string $folder, string $namespace): array
    {
        $classes = [];

        foreach (DomainFileReader::filesUnder($folder) as $file) {
            if (str_ends_with($file->getFilename(), 'Test.php')) {
                $classes[] = $namespace.'\\'.str_replace(
                    '/',
                    '\\',
                    substr($file->getPathname(), strlen($folder) + 1, -4),
                );
            }
        }

        sort($classes);

        return $classes;
    }
}

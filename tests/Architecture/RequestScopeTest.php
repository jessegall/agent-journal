<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RequestScopeScan;
use Tests\Fixtures\RequestScope\ScopedResolver;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class RequestScopeTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'Reads all application classes and checks request and resolver inheritance.')]
    public function test_form_requests_and_resolvers_are_scoped(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    public function test_an_unscoped_request_and_resolver_are_reported(): void
    {
        $fixture = 'tests/Fixtures/RequestScope';
        $actual = self::locationsOf(self::findingsIn([base_path($fixture)]));
        $this->assertSame(
            ["{$fixture}/UnscopedRequest.php:9", "{$fixture}/UnscopedResolver.php:13"],
            $actual,
        );
    }

    public function test_a_resolver_reads_only_once_even_when_its_value_is_null(): void
    {
        $resolver = new ScopedResolver();

        $this->assertNull($resolver());
        $this->assertNull($resolver->resolve());
        $this->assertSame(1, $resolver->calls);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $findings = [];

        foreach (ArchitectureTester::findingsInFolders(RequestScopeScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $file = str_replace(base_path().'/', '', $path);
                $findings[] = "{$file}:{$result['line']} {$result['fault']}";
            }
        }

        return $findings;
    }
}

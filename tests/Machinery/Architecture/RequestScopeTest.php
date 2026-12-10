<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RequestScopeScan;
use Tests\Fixtures\RequestScope\ScopedResolver;
use Tests\Architecture\TestCase;

final class RequestScopeTest extends TestCase
{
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

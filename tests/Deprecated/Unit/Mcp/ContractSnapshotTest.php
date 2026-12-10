<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Mcp;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Mcp\Support\ContractSnapshot;
use Illuminate\Filesystem\Filesystem;
use Tests\Deprecated\TestCase;

final class ContractSnapshotTest extends TestCase
{
    /**
     * Every installed domain, since the tools of them all are what this test reads.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    public function test_published_contract_matches_the_catalogue(): void
    {
        $snapshot = $this->app->make(ContractSnapshot::class);
        $files = $this->app->make(Filesystem::class);
        $recorded = $files->get(base_path(ContractSnapshot::PATH));
        $current = $snapshot->render();
        self::assertSame($recorded, $current, 'Regenerate the MCP contract with mcp:contract.');
    }
}

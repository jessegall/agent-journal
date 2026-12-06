<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ModelResolverUseScan;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;

/**
 * A model never uses a resolver: its records are read by makers on its resolver, called by the code that needs them.
 */
final class ModelResolverUseTest extends TestCase
{
    public function test_no_model_names_a_resolver(): void
    {
        $folders = [app_path(), ...DomainFiles::domainCode()];
        $findings = ScanCache::findings(new ModelResolverUseScan(), DomainFiles::in($folders));

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_a_model_that_names_a_resolver_is_found(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/ModelResolverUse/Models/Note.php';
        $findings = ScanCache::findings(new ModelResolverUseScan(), [$fixture]);

        $this->assertSame(["{$fixture}:19"], self::locationsOf($findings));
    }
}

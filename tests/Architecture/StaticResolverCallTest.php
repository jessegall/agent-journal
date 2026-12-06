<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\StaticResolverCallScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * A command handler takes the subject resolvers it reads through its constructor, never by a static call.
 */
final class StaticResolverCallTest extends TestCase
{
    public function test_no_handler_calls_a_subject_resolver_statically(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ScanCache::findings(new StaticResolverCallScan(), DomainFileReader::in($folders));

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_a_handler_that_calls_a_subject_resolver_statically_is_found(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/InjectedResolver/Commands/RenameAgentHandler.php';
        $findings = ScanCache::findings(new StaticResolverCallScan(), [$fixture]);

        $this->assertSame(["{$fixture}:20"], self::locationsOf($findings));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverConstructorFormat;
use Tests\Architecture\Support\ResolverRelationshipLayout;
use Tests\Architecture\Support\ResolverRelationshipScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\ResolverConstructors;

final class ResolverRelationshipTest extends TestCase
{
    public function test_a_single_relationship_moves_into_load_and_the_redundant_parameter_is_removed(): void
    {
        $path = base_path('tests/Fixtures/ResolverRelationships/ReadSessionHandler.php');
        $original = ParsedFile::fromPath($path);
        $this->assertCount(1, ArchitectureTester::findings(ResolverRelationshipScan::class, [$path]));

        $loaded = ParsedFile::fromCode($path, ResolverRelationshipLayout::loaded($original));
        $written = ResolverConstructorFormat::formatted($loaded);
        $formatted = ParsedFile::fromCode($path, $written);

        $load = "#[Bind, Lock, Load('sessionToken', 'agent', 'switch')]";
        $arguments = 'nameOf(AgentSession $session)';
        $property = '$session->agent->name';
        $optional = 'return $session->switch;';
        $throwing = '$session->switch()->firstOrFail()';

        $this->assertStringContainsString($load, $written);
        $this->assertStringContainsString($arguments, $written);
        $this->assertStringContainsString($property, $written);
        $this->assertStringContainsString($optional, $written);
        $this->assertStringContainsString($throwing, $written);
        $this->assertStringNotContainsString('agent()', $written);
        $this->assertSame($written, ResolverRelationshipLayout::loaded($formatted));
    }

    public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
    {
        $fixture = 'tests/Fixtures/ResolverRelationships';

        $found = self::findingsAfterTool(new ResolverConstructors(), ResolverRelationshipScan::class, [$fixture]);

        $this->assertSame([], $found);
    }

    #[TimeLimit(seconds: 60, reason: 'Reads every resolver consumer through the scan cache.')]
    public function test_a_resolver_loads_the_single_relationships_its_consumer_reads(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $found = ArchitectureTester::findingsInFolders(ResolverRelationshipScan::class, $folders);

        $this->assertNoResults(array_filter($found), 'Run php tools/refactor resolver-constructors --apply.');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Resolvers\AgentPick;
use Tests\Fixtures\Resolvers\ContainerBuiltAgentReader;
use Tests\Fixtures\Resolvers\EveryUserReader;
use Tests\Fixtures\Resolvers\LoadedAgentReader;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;
use Tests\Machinery\Resolvers\TestsMachinery;

#[TestsMachinery(ResolverFactory::class)]
final class ResolverFactoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_class_the_container_builds_reads_through_its_resolver_properties(): void
    {
        $this->journal->idleAgent('Ada');

        $reader = $this->app->make(ContainerBuiltAgentReader::class);

        $this->assertSame(['Ada'], $reader->loadedNames());
        $this->assertTrue($reader->hasFirstAgent());
    }

    public function test_a_parameter_typed_as_a_target_and_a_shape_gets_the_targets_reader_in_that_shape(): void
    {
        $ada = $this->journal->createUser('Ada');

        $names = ResolverFactory::build(EveryUserReader::class, ResolverContext::of([]))->names();

        $this->assertContains($ada->name, $names);
    }

    public function test_a_loaded_relationship_is_read_with_its_record_under_the_records_lock(): void
    {
        $this->journal->owner()->agent('Main');
        $entry = ResolverContext::of(['command' => new AgentPick($this->journal->agentCalled('Main')->id)]);
        DB::enableQueryLog();

        $reader = ResolverFactory::build(LoadedAgentReader::class, $entry);

        $this->assertTrue($reader->areRestartsLoaded());
        $restartReads = array_filter(array_column(DB::getQueryLog(), 'query'), self::readsRestarts(...));
        $this->assertCount(1, $restartReads);
        $this->assertStringEndsWith(ReadLock::Update->value, array_values($restartReads)[0]);
    }

    private static function readsRestarts(string $statement): bool
    {
        return str_contains($statement, 'agent_restarts');
    }
}

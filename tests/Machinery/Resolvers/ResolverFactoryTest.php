<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\RequiredRecordNotRead;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\Resolvers\AgentPick;
use Tests\Fixtures\Resolvers\BoundUserReader;
use Tests\Fixtures\Resolvers\CallingUserReader;
use Tests\Fixtures\Resolvers\EveryUserReader;
use Tests\Fixtures\Resolvers\LoadedAgentReader;
use Tests\Fixtures\Resolvers\MisloadedAgentReader;
use Tests\Fixtures\Resolvers\PickedUserMissing;
use Tests\Fixtures\Resolvers\PickedUserReader;
use Tests\Fixtures\Resolvers\RequiringUserReader;
use Tests\Fixtures\Resolvers\ThrowingUserReader;
use Tests\Fixtures\Resolvers\UnreadModelRequirer;
use Tests\Fixtures\Resolvers\UserPick;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsMachinery(ResolverFactory::class)]
final class ResolverFactoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_parameter_typed_as_a_target_and_a_shape_gets_the_targets_reader_in_that_shape(): void
    {
        $ada = $this->journal->createUser('Ada');

        $names = ResolverFactory::build(EveryUserReader::class, ResolverContext::of([]))->names();

        $this->assertContains($ada->name, $names);
    }

    public function test_a_class_scope_keeps_its_readers_to_the_records_the_entry_picks(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['command' => new UserPick(strtoupper($ada->id))]);

        $reader = ResolverFactory::build(PickedUserReader::class, $entry);

        $this->assertSame([$ada->id], $reader->pickedIds());
    }

    public function test_a_class_meets_its_requirements_when_the_record_it_requires_is_there(): void
    {
        $ada = $this->journal->createUser('Ada');
        $entry = ResolverContext::of(['command' => new UserPick($ada->id)]);

        $this->assertTrue(ResolverFactory::meetsRequirements(RequiringUserReader::class, $entry));
        $this->assertTrue(ResolverFactory::meetsRequirements(ThrowingUserReader::class, $entry));
    }

    public function test_a_missing_record_fails_the_requirement_and_throws_what_it_names(): void
    {
        $entry = ResolverContext::of(['command' => new UserPick(strtolower((string) Str::ulid()))]);

        $this->assertFalse(ResolverFactory::meetsRequirements(RequiringUserReader::class, $entry));
        $this->assertThrows(static fn () => ResolverFactory::meetsRequirements(ThrowingUserReader::class, $entry), PickedUserMissing::class);
        $this->assertThrows(static fn () => ResolverFactory::meetsRequirements(CallingUserReader::class, $entry), PickedUserMissing::class);
    }

    public function test_a_requirement_of_a_model_the_class_has_no_resolver_for_is_refused(): void
    {
        $this->assertThrows(
            static fn () => ResolverFactory::meetsRequirements(UnreadModelRequirer::class, ResolverContext::of([])),
            RequiredRecordNotRead::class,
        );
    }

    public function test_scopes_declared_on_a_parameter_replace_the_class_scopes(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['command' => new UserPick($ada->id)]);
        $reader = ResolverFactory::build(PickedUserReader::class, $entry);

        $this->assertGreaterThan(1, $reader->everyUserCount());
    }

    public function test_a_bound_parameter_with_no_delegate_named_reads_one_record_by_the_commands_id(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['command' => new UserPick($ada->id)]);

        $reader = ResolverFactory::build(BoundUserReader::class, $entry);
        ResolverFactory::checkScopes(BoundUserReader::class, ['command' => UserPick::class]);

        $this->assertSame($ada->id, $reader->pickedId());
        $this->assertThrows(
            fn () => ResolverFactory::checkScopes(BoundUserReader::class, ['command' => BoundUserReader::class]),
            EntryValueRefused::class,
        );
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

    public function test_a_relationship_the_model_does_not_declare_is_refused_when_the_class_is_checked(): void
    {
        $this->assertThrows(
            fn () => ResolverFactory::checkScopes(MisloadedAgentReader::class, ['command' => AgentPick::class]),
            ResolverInjectionRefused::class,
        );
    }

    public function test_a_scope_whose_entry_value_is_missing_refuses_the_read(): void
    {
        $this->journal->createUser('Ada');

        $reader = ResolverFactory::build(PickedUserReader::class, ResolverContext::of([]));

        $this->assertThrows(fn () => $reader->pickedIds(), EntryValueRefused::class);
    }

    public function test_the_scopes_a_class_declares_pass_when_its_entry_holds_every_value_they_take(): void
    {
        ResolverFactory::checkScopes(PickedUserReader::class, ['command' => UserPick::class]);

        $this->assertThrows(
            fn () => ResolverFactory::checkScopes(PickedUserReader::class, ['command' => AgentPick::class]),
            EntryValueRefused::class,
        );
    }

    private static function readsRestarts(string $statement): bool
    {
        return str_contains($statement, 'agent_restarts');
    }
}

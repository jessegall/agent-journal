<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Tests\Fixtures\Resolvers\BoundUserReader;
use Tests\Fixtures\Resolvers\EveryUserReader;
use Tests\Fixtures\Resolvers\PickedUserReader;
use Tests\Fixtures\Resolvers\UnshapedUserReader;
use Tests\Fixtures\Resolvers\UserBesideOptionalUser;
use Tests\Fixtures\Resolvers\UserBesidePickedUser;
use Tests\Fixtures\Resolvers\UserPick;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;
use Throwable;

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

    public function test_a_target_resolver_with_no_shape_is_refused_by_its_parameter_name(): void
    {
        $this->assertThrows(
            fn () => ResolverFactory::build(UnshapedUserReader::class, ResolverContext::of([])),
            self::refusesUnshaped('users'),
        );
    }

    public function test_a_class_scope_keeps_its_readers_to_the_records_the_entry_picks(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['pick' => new UserPick(strtoupper($ada->id))]);

        $reader = ResolverFactory::build(PickedUserReader::class, $entry);

        $this->assertSame([$ada->id], $reader->pickedIds());
    }

    public function test_scopes_declared_on_a_parameter_replace_the_class_scopes(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['pick' => new UserPick($ada->id)]);
        $reader = ResolverFactory::build(PickedUserReader::class, $entry);

        $this->assertGreaterThan(1, $reader->everyUserCount());
    }

    public function test_a_scope_reads_a_column_of_an_earlier_resolver_property_by_its_name(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['pick' => new UserPick($ada->id)]);

        $reader = ResolverFactory::build(UserBesidePickedUser::class, $entry);
        ResolverFactory::checkScopes(UserBesidePickedUser::class, ['pick' => UserPick::class]);

        $this->assertSame([$ada->id, $ada->id], [$reader->pickedId(), $reader->besideId()]);
    }

    public function test_a_bound_parameter_reads_by_the_commands_id_or_an_earlier_propertys_column(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = ResolverContext::of(['command' => new UserPick($ada->id)]);

        $reader = ResolverFactory::build(BoundUserReader::class, $entry);
        ResolverFactory::checkScopes(BoundUserReader::class, ['command' => UserPick::class]);

        $this->assertSame([$ada->id, $ada->id], [$reader->pickedId(), $reader->besideId()]);
        $this->assertThrows(
            fn () => ResolverFactory::checkScopes(BoundUserReader::class, ['command' => BoundUserReader::class]),
            EntryValueRefused::class,
        );
    }

    public function test_a_scope_reading_an_absent_earlier_record_keeps_no_record(): void
    {
        $ada = $this->journal->createUser('Ada');
        $absent = ResolverContext::of(['pick' => new UserPick(strrev($ada->id))]);
        $present = ResolverContext::of(['pick' => new UserPick($ada->id)]);

        $withoutUser = ResolverFactory::build(UserBesideOptionalUser::class, $absent);
        $withUser = ResolverFactory::build(UserBesideOptionalUser::class, $present);

        $this->assertSame([false, false], [$withoutUser->hasPicked(), $withoutUser->hasBeside()]);
        $this->assertSame([true, true], [$withUser->hasPicked(), $withUser->hasBeside()]);
    }

    public function test_a_scope_whose_entry_value_is_missing_refuses_the_read(): void
    {
        $this->journal->createUser('Ada');

        $reader = ResolverFactory::build(PickedUserReader::class, ResolverContext::of([]));

        $this->assertThrows(fn () => $reader->pickedIds(), EntryValueRefused::class);
    }

    public function test_the_scopes_a_class_declares_pass_when_its_entry_holds_every_value_they_take(): void
    {
        ResolverFactory::checkScopes(PickedUserReader::class, ['pick' => UserPick::class]);

        $this->assertThrows(
            fn () => ResolverFactory::checkScopes(PickedUserReader::class, ['command' => UserPick::class]),
            EntryValueRefused::class,
        );
    }

    /**
     * Whether a failure is the refusal of this parameter for naming a target without what it resolves as.
     *
     * @return Closure(Throwable): bool
     */
    private static function refusesUnshaped(string $parameter): Closure
    {
        $expected = ResolverInjectionRefused::withoutResolvesAs($parameter);

        return fn (Throwable $failure): bool => $failure instanceof ResolverInjectionRefused
            && $failure->getMessage() === $expected->getMessage();
    }
}

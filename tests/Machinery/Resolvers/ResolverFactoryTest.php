<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;
use PhpOption\None;
use Tests\Fixtures\Resolvers\EveryUserReader;
use Tests\Fixtures\Resolvers\PickedUserReader;
use Tests\Fixtures\Resolvers\UnshapedUserReader;
use Tests\Fixtures\Resolvers\UserPick;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;
use Throwable;

#[TestsMachinery(ResolverFactory::class)]
final class ResolverFactoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_parameter_typed_as_a_subject_and_a_shape_gets_the_subjects_reader_in_that_shape(): void
    {
        $ada = $this->journal->createUser('Ada');

        $names = ResolverFactory::build(EveryUserReader::class, ResolverContext::empty())->names();

        $this->assertContains($ada->name, $names);
    }

    public function test_a_subject_resolver_with_no_shape_is_refused_by_its_parameter_name(): void
    {
        $this->assertThrows(
            fn () => ResolverFactory::build(UnshapedUserReader::class, ResolverContext::empty()),
            self::refusesUnshaped('users'),
        );
    }

    public function test_a_class_scope_keeps_its_readers_to_the_records_the_entry_picks(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = new ResolverContext(['pick' => new UserPick(strtoupper($ada->id))], None::create(), None::create());

        $reader = ResolverFactory::build(PickedUserReader::class, $entry);

        $this->assertSame([$ada->id], $reader->pickedIds());
    }

    public function test_scopes_declared_on_a_parameter_replace_the_class_scopes(): void
    {
        $ada = $this->journal->createUser('Ada');
        $this->journal->createUser('Grace');
        $entry = new ResolverContext(['pick' => new UserPick($ada->id)], None::create(), None::create());
        $reader = ResolverFactory::build(PickedUserReader::class, $entry);

        $this->assertGreaterThan(1, $reader->everyUserCount());
    }

    public function test_a_scope_whose_entry_value_is_missing_refuses_the_read(): void
    {
        $this->journal->createUser('Ada');

        $reader = ResolverFactory::build(PickedUserReader::class, ResolverContext::empty());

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
     * Whether a failure is the refusal of this parameter for naming a subject without a shape.
     *
     * @return Closure(Throwable): bool
     */
    private static function refusesUnshaped(string $parameter): Closure
    {
        $expected = ResolverInjectionRefused::notSubjectAndShape($parameter);

        return fn (Throwable $failure): bool => $failure instanceof ResolverInjectionRefused
            && $failure->getMessage() === $expected->getMessage();
    }
}

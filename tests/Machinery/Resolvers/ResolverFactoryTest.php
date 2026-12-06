<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Tests\Fixtures\Resolvers\EveryUserReader;
use Tests\Fixtures\Resolvers\UnshapedUserReader;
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

        $names = ResolverFactory::build(EveryUserReader::class)->names();

        $this->assertContains($ada->name, $names);
    }

    public function test_a_subject_resolver_with_no_shape_is_refused_by_its_parameter_name(): void
    {
        $this->assertThrows(
            fn () => ResolverFactory::build(UnshapedUserReader::class),
            self::refusesUnshaped('users'),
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

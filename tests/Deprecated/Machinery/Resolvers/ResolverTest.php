<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\Attributes\Resolver;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Resolvers\LockedUserReader;
use Tests\Fixtures\Resolvers\SignedInUserGreeting;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A constructor parameter marked #[Resolver] and typed as a target and a shape gets that target's maker: the
 * current record, or the record of the route value named like the parameter.
 */
#[TestsMachinery(Resolver::class)]
final class ResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_authenticated_user_parameter_gets_the_signed_in_user(): void
    {
        $owner = User::factory()->create();

        $this->assertSame('guest', $this->app->make(SignedInUserGreeting::class)->name());

        $this->actingAs($owner);
        $this->app->forgetScopedInstances();
        $this->assertSame($owner->name, $this->app->make(SignedInUserGreeting::class)->name());
    }

    public function test_a_read_marked_locked_reads_one_and_an_optional_record_under_a_lock(): void
    {
        $owner = User::factory()->create();
        $reader = $this->app->make(LockedUserReader::class);
        DB::enableQueryLog();

        $reader->userWithId($owner->id);
        $reader->optionalUserWithId($owner->id);

        $reads = array_column(DB::getQueryLog(), 'query');
        $this->assertCount(2, array_filter($reads, self::isLockedRead(...)));
    }

    public function test_a_resolver_narrowed_after_it_was_read_reads_its_own_records(): void
    {
        [, $second] = User::factory()->count(2)->create();
        $users = UserResolver::manyInScope(static fn (JournalBuilder $query) => $query);
        $users->resolve();

        $narrowed = $users->byId($second->id)->resolve();

        $this->assertSame([$second->id], $narrowed->pluck('id')->all());
    }

    private static function isLockedRead(string $query): bool
    {
        return str_contains($query, 'for update');
    }
}

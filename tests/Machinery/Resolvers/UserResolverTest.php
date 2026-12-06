<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Access\Models\User;
use App\Http\Pages\Resolvers\AuthenticatedUserResolver;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The signed-in user's resolver answers that user, or none for a guest; the user subject reads any user by id, and
 * refuses or leaves out an id no user has.
 */
#[TestsMachinery(UserResolver::class)]
final class UserResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_guest_has_no_current_user(): void
    {
        $this->assertTrue(ResolverFactory::make(AuthenticatedUserResolver::class)->resolve()->isEmpty());
    }

    public function test_the_signed_in_user_is_current(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $current = ResolverFactory::make(AuthenticatedUserResolver::class)->resolve();

        $this->assertSame($owner->id, $current->get()->id);
    }

    public function test_users_are_read_by_their_ids(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $users = UserResolver::manyById($owner->id, $other->id)->resolve();
        $page = UserResolver::pageById(new RecordPage(), $owner->id, $other->id)->resolve();

        $this->assertEqualsCanonicalizing([$owner->id, $other->id], $users->pluck('id')->all());
        $this->assertSame(2, $page->total());
    }

    public function test_an_id_in_capitals_reads_the_same_user(): void
    {
        $owner = User::factory()->create();
        $capitalId = strtoupper($owner->id);

        $this->assertSame($owner->id, UserResolver::oneById($capitalId)->resolve()->id);
        $this->assertSame([$owner->id], UserResolver::manyById($capitalId)->resolve()->pluck('id')->all());
    }

    public function test_an_id_no_user_has_is_left_out_or_refused(): void
    {
        $missingId = Str::lower((string) Str::ulid());

        $this->assertTrue(UserResolver::optionalById($missingId)->resolve()->isEmpty());

        $this->expectException(ModelMissing::class);
        UserResolver::oneById($missingId)->resolve();
    }
}

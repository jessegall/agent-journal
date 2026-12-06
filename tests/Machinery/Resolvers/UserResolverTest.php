<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Access\Models\User;
use App\Http\Pages\Resolvers\AuthenticatedUserResolver;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverFactory;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The user subject reads only the signed-in user's own record: current() resolves it, or none for a guest, and every
 * maker refuses or leaves out another user's record.
 */
#[TestsMachinery(UserResolver::class)]
final class UserResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_guest_has_no_current_user(): void
    {
        $this->assertTrue(ResolverFactory::make(AuthenticatedUserResolver::class)->resolve()->isEmpty());
    }

    public function test_the_signed_in_user_is_current_and_in_every_resolver_of_their_id(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $current = ResolverFactory::make(AuthenticatedUserResolver::class);
        $signedInUsers = UserResolver::manyById($owner->id);

        $this->assertSame($owner->id, $current->resolve()->get()->id);
        $this->assertTrue($current->holds($owner->id));
        $this->assertSame([$owner->id], $signedInUsers->resolve()->pluck('id')->all());
        $this->assertSame(1, UserResolver::pageById(new RecordPage(), $owner->id)->resolve()->total());
    }

    public function test_another_users_record_is_refused_or_left_out(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);

        $this->assertTrue(UserResolver::optionalById($other->id)->resolve()->isEmpty());
        $this->assertFalse(ResolverFactory::make(AuthenticatedUserResolver::class)->holds($other->id));

        $this->expectException(ModelMissing::class);
        UserResolver::oneById($other->id)->resolve();
    }
}

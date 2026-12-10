<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Access;

use App\Deprecated\Http\Pages\Resolvers\UserDataResolver;
use Tests\Deprecated\TestCase;

/**
 * Access hands other domains the signed-in user as the current user: id and display name, nothing for a guest.
 */
final class UserDataResolverTest extends TestCase
{
    public function test_a_guest_has_no_current_user(): void
    {
        $this->assertTrue($this->app->make(UserDataResolver::class)->resolve()->isEmpty());
    }
}

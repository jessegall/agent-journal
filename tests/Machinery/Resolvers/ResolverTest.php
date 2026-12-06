<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Access\Models\User;
use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Fixtures\Resolvers\SignedInUserGreeting;
use Tests\Fixtures\Resolvers\UserOfRoute;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A constructor parameter marked #[Resolver] and typed as a subject and a shape gets that subject's maker: the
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

    public function test_a_parameter_reads_the_route_value_of_its_name(): void
    {
        $owner = User::factory()->create();
        $missingId = Str::lower((string) Str::ulid());
        Route::middleware('web')->get('/resolver-fixture/users/{user}', self::nameOfRouteUser(...));
        $this->actingAs($owner);

        $this->get("/resolver-fixture/users/{$owner->id}")->assertOk()->assertSee($owner->name);

        $this->withoutExceptionHandling();
        $this->expectException(ModelMissing::class);
        $this->get("/resolver-fixture/users/{$missingId}");
    }

    private static function nameOfRouteUser(UserOfRoute $reader): string
    {
        return $reader->name();
    }
}

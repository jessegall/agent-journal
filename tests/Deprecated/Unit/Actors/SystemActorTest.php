<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Actors;

use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\ActorStore;
use App\Deprecated\Actors\Exceptions\InvalidActorText;
use App\Deprecated\Actors\SystemActor;
use Tests\Deprecated\Support\Exceptions\SimulatedFailure;
use Tests\Deprecated\TestCase;

/**
 * The journal itself is an actor that only sends, that text from outside can never name, and that only trusted Core
 * code acts as, for exactly the work it runs.
 */
final class SystemActorTest extends TestCase
{
    public function test_text_from_outside_never_names_the_system(): void
    {
        $this->assertTrue(ActorReference::system()->isSameAs(ActorReference::of(new SystemActor())));
        $this->expectException(InvalidActorText::class);

        ActorReference::fromText('system:1');
    }

    public function test_acting_as_the_system_lasts_only_for_its_work_even_when_it_throws(): void
    {
        $store = $this->app->make(ActorStore::class);
        $store->set(new User()->forceFill(['id' => '01jd8x0g9m3qz6v4k2t7r5w1ce']), new OwnerAuthority('test'));

        $inside = $store->actAsSystem('test', fn () => $store->actor()->actorType());

        $this->assertThrows(
            fn () => $store->actAsSystem('test', fn () => throw SimulatedFailure::of('failed')),
            SimulatedFailure::class,
        );

        $this->assertSame(SystemActor::storedType(), $inside);
        $this->assertSame(User::storedType(), $store->actor()->actorType());
    }
}

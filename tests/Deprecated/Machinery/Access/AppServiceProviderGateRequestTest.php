<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Access;

use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Providers\AppServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Under Octane each request runs in a copy of the worker's container with its own scoped actor; the Gate the worker
 * built at boot still answers for the actor of the request in hand.
 */
#[TestsMachinery(AppServiceProvider::class)]
final class AppServiceProviderGateRequestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_gate_decides_for_the_actor_of_the_request_container(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $gate = $this->app->make(Gate::class);
        $this->app->forgetScopedInstances();
        $request = clone $this->app;
        Container::setInstance($request);

        try {
            $decisions = $request->make(CurrentActorSetter::class)->within(
                ActorReference::of($owner),
                new OwnerAuthority('the web sign-in'),
                fn (): array => [
                    $gate->allows('read', Account::class),
                    $gate->forUser($owner)->allows('read', Account::class),
                ],
            );
        } finally {
            Container::setInstance($this->app);
        }

        $this->assertSame([true, true], $decisions);
    }
}

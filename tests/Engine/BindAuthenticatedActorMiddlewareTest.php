<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Exceptions\ActorMissing;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\ActorTypeRefused;
use App\Engine\Bus\Middleware\BindAuthenticatedActorMiddleware;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Tests\Engine\Fixtures\SignBoxAsRobotCommand;
use Tests\Engine\Fixtures\SignBoxAsUserCommand;
use Tests\Engine\Fixtures\SignBoxCommand;

#[EngineTest(BindAuthenticatedActorMiddleware::class)]
final class BindAuthenticatedActorMiddlewareTest extends TestDomainTestCase
{
    public function test_a_command_runs_as_the_signed_in_actor(): void
    {
        $actor = $this->actor();

        $this->assertSame($actor->actorId(), $this->dispatch(new SignBoxCommand()));
    }

    public function test_a_command_is_refused_while_nobody_is_signed_in(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new SignBoxCommand()), ActorMissing::class);
    }

    public function test_a_command_for_one_type_of_actor_runs_for_that_type(): void
    {
        $user = $this->actor();

        $this->assertSame($user->actorId(), $this->dispatch(new SignBoxAsUserCommand()));
    }

    public function test_a_command_for_one_type_of_actor_is_refused_for_another_type(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new SignBoxAsRobotCommand()), ActorTypeRefused::class);
    }

    public function test_one_command_dispatched_by_two_actors_runs_as_each_of_them(): void
    {
        $first = $this->newActor();
        $second = $this->newActor();
        $command = new SignBoxCommand();

        $signed = [
            $this->asActor($first, fn () => $this->dispatch($command)),
            $this->asActor($second, fn () => $this->dispatch($command)),
        ];

        $this->assertSame([$first->actorId(), $second->actorId()], $signed);
    }

    public function test_a_request_s_command_runs_as_the_actor_that_request_signed_in(): void
    {
        $user = $this->newActor();
        $request = $this->requestContainer();

        $request->make(CurrentActor::class)->actAs($user);

        $signed = $request->make(CommandBus::class)->dispatch(new SignBoxCommand());

        $this->assertSame($user->actorId(), $signed);
        $this->assertTrue($this->current()->acting()->isEmpty());
    }

    /**
     * A container for one request, made from the worker's as Octane makes it.
     */
    private function requestContainer(): Application
    {
        $container = clone $this->app;

        $container->instance('app', $container);
        $container->instance(Container::class, $container);

        $container->forgetScopedInstances();

        return $container;
    }
}

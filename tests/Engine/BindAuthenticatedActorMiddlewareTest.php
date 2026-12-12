<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Exceptions\ActorMissing;
use App\Engine\Bus\Middleware\BindAuthenticatedActorMiddleware;
use App\Engine\Testing\Attributes\EngineTest;
use Tests\Engine\Fixtures\SignBoxCommand;

#[EngineTest(BindAuthenticatedActorMiddleware::class)]
final class BindAuthenticatedActorMiddlewareTest extends TestDomainTestCase
{
    public function test_a_command_runs_as_the_signed_in_actor(): void
    {
        $actor = $this->actor();

        $this->assertSame($actor->getKey(), $this->dispatch(new SignBoxCommand()));
    }

    public function test_a_command_is_refused_while_nobody_is_signed_in(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new SignBoxCommand()), ActorMissing::class);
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

        $this->assertSame([$first->getKey(), $second->getKey()], $signed);
    }
}

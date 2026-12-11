<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Actors\KeyedActor;
use App\Engine\Bus\Exceptions\ActorRefused;
use App\Engine\Bus\Middleware\ResolveBindingsMiddleware;
use App\Engine\Testing\Attributes\EngineTest;
use EngineTests\Fixtures\FindBookCommand;
use EngineTests\Fixtures\NameReadersCommand;
use EngineTests\Fixtures\ShelfKeeperOnlyCommand;
use EngineTests\Fixtures\ShelveBookCommand;
use EngineTests\Fixtures\StockShelfCommand;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[EngineTest(ResolveBindingsMiddleware::class)]
final class ResolveBindingsMiddlewareTest extends TestDomainTestCase
{
    public function test_a_root_target_is_loaded_and_a_child_found_through_it(): void
    {
        $actor = $this->actor()->getKey();
        $shelf = $this->dispatch(new StockShelfCommand($actor, 'Fiction'));
        $book = $this->dispatch(new ShelveBookCommand($actor, $shelf->id, 'Dune'));

        $found = $this->dispatch(new FindBookCommand($actor, $shelf->id, $book->id));

        $this->assertSame($book->id, $found->id);
    }

    public function test_a_child_under_another_root_is_not_found(): void
    {
        $actor = $this->actor()->getKey();
        $shelf = $this->dispatch(new StockShelfCommand($actor, 'Fiction'));
        $other = $this->dispatch(new StockShelfCommand($actor, 'History'));
        $book = $this->dispatch(new ShelveBookCommand($actor, $other->id, 'Rome'));

        $this->assertThrows(fn () => $this->dispatch(new FindBookCommand($actor, $shelf->id, $book->id)), ModelNotFoundException::class);
    }

    public function test_actor_targets_are_bound_as_actors(): void
    {
        $readers = [KeyedActor::fresh()->getKey(), KeyedActor::fresh()->getKey()];

        $ids = $this->dispatch(new NameReadersCommand($this->actor()->getKey(), $readers));

        $this->assertSame($readers, $ids);
    }

    public function test_an_actor_of_another_kind_is_refused(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new ShelfKeeperOnlyCommand($this->actor()->getKey())), ActorRefused::class);
    }
}

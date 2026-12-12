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
        $shelf = $this->dispatch(new StockShelfCommand('Fiction'));
        $book = $this->dispatch(new ShelveBookCommand($shelf->id, 'Dune'));

        $found = $this->dispatch(new FindBookCommand($shelf->id, $book->id));

        $this->assertSame($book->id, $found->id);
    }

    public function test_a_child_under_another_root_is_not_found(): void
    {
        $actor = $this->actor()->getKey();
        $shelf = $this->dispatch(new StockShelfCommand('Fiction'));
        $other = $this->dispatch(new StockShelfCommand('History'));
        $book = $this->dispatch(new ShelveBookCommand($other->id, 'Rome'));

        $this->assertThrows(fn () => $this->dispatch(new FindBookCommand($shelf->id, $book->id)), ModelNotFoundException::class);
    }

    public function test_actor_targets_are_bound_as_actors(): void
    {
        $readerIds = [KeyedActor::fresh()->getKey(), KeyedActor::fresh()->getKey()];

        $ids = $this->dispatch(new NameReadersCommand($readerIds));

        $this->assertSame($readerIds, $ids);
    }

    public function test_an_actor_of_another_kind_is_refused(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new ShelfKeeperOnlyCommand($this->actor()->getKey())), ActorRefused::class);
    }
}

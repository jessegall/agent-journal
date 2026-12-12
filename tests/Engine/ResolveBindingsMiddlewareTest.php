<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Middleware\ResolveBindingsMiddleware;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Engine\Fixtures\FindBookCommand;
use Tests\Engine\Fixtures\NameReadersCommand;
use Tests\Engine\Fixtures\ShelveBookCommand;
use Tests\Engine\Fixtures\StockBoxCommand;

#[EngineTest(ResolveBindingsMiddleware::class)]
final class ResolveBindingsMiddlewareTest extends TestDomainTestCase
{
    public function test_a_root_target_is_loaded_and_a_child_found_through_it(): void
    {
        $actor = $this->actor()->getKey();
        $collection = $this->dispatch(new StockBoxCommand('Fiction'));
        $book = $this->dispatch(new ShelveBookCommand($collection->id, 'Dune'));

        $found = $this->dispatch(new FindBookCommand($collection->id, $book->id));

        $this->assertSame($book->id, $found->id);
    }

    public function test_a_child_under_another_root_is_not_found(): void
    {
        $actor = $this->actor()->getKey();
        $collection = $this->dispatch(new StockBoxCommand('Fiction'));
        $different = $this->dispatch(new StockBoxCommand('History'));
        $book = $this->dispatch(new ShelveBookCommand($different->id, 'Rome'));

        $this->assertThrows(fn () => $this->dispatch(new FindBookCommand($collection->id, $book->id)), ModelNotFoundException::class);
    }

    public function test_actor_targets_are_bound_as_actors(): void
    {
        $readerIds = [
            $this->newActor()->getKey(),
            $this->newActor()->getKey(),
        ];

        $ids = $this->dispatch(new NameReadersCommand($readerIds));

        $this->assertSame($readerIds, $ids);
    }
}

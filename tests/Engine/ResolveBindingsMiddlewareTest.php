<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\LockedRootRegistry;
use App\Engine\Bus\Middleware\ResolveBindingsMiddleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\Engine\Fixtures\Book;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\FindBookCommand;
use Tests\Engine\Fixtures\NameReadersCommand;
use Tests\Engine\Fixtures\ShelveBookCommand;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ResolveBindingsMiddleware::class)]
final class ResolveBindingsMiddlewareTest extends TestDomainTestCase
{
    public function test_a_root_target_is_loaded_and_a_child_found_through_it(): void
    {
        $actor = $this->actor()->actorId();
        $collection = $this->dispatch(new StockBoxCommand('Fiction'));
        $book = $this->dispatch(new ShelveBookCommand($collection->id, 'Dune'));

        $found = $this->dispatch(new FindBookCommand($collection->id, $book->id));

        $this->assertSame($book->id, $found->id);
    }

    public function test_a_child_under_another_root_is_not_found(): void
    {
        $actor = $this->actor()->actorId();
        $collection = $this->dispatch(new StockBoxCommand('Fiction'));
        $different = $this->dispatch(new StockBoxCommand('History'));
        $book = $this->dispatch(new ShelveBookCommand($different->id, 'Rome'));

        $this->assertThrows(
            fn () => $this->dispatch(new FindBookCommand($collection->id, $book->id)),
            ModelNotFoundException::class,
        );
    }

    public function test_actor_targets_are_bound_as_actors(): void
    {
        $readerIds = [$this->newActor()->actorId(), $this->newActor()->actorId()];

        $ids = $this->dispatch(new NameReadersCommand($readerIds));

        $this->assertSame($readerIds, $ids);
    }

    public function test_the_roots_of_a_command_are_locked_once_in_the_order_of_their_ids(): void
    {
        $this->actor();

        $first = $this->dispatch(new StockBoxCommand('Fiction'))->id;
        $second = $this->dispatch(new StockBoxCommand('History'))->id;

        $this->assertSame([$first, $second], Box::lockMany([$second, $first, $second])->keys()->all());

        $roots = LockedRootRegistry::of([Box::class => [$second, $first, 'gone']]);

        $this->assertSame($second, $roots->findOrFail(Box::class, $second)->getKey());
        $this->assertTrue($roots->find(Box::class, 'gone')->isEmpty());
    }

    public function test_a_held_root_or_child_lets_a_row_through_that_only_refers_to_it(): void
    {
        $this->actor();

        $box = $this->dispatch(new StockBoxCommand('Fiction'));
        $book = $this->dispatch(new ShelveBookCommand($box->id, 'Dune'));

        DB::enableQueryLog();

        $held = Box::lockMany([$box->id])->sole();
        Book::findLockedUnder($held, $book->id);

        foreach (array_column(DB::getQueryLog(), 'query') as $query) {
            $this->assertStringEndsWith('for no key update', $query);
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Middleware\ResolveBindingsMiddleware;
use App\Engine\Bus\RootRegistry;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\Engine\Fixtures\Book;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\FindBookCommand;
use Tests\Engine\Fixtures\NameReadersCommand;
use Tests\Engine\Fixtures\ShelveBookCommand;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(ResolveBindingsMiddleware::class)]
final class ResolveBindingsMiddlewareTest extends TestDomainTestCase
{
    use CountsDatabaseQueries;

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

    public function test_what_a_worker_does_next_binds_its_actors_anew(): void
    {
        $command = new NameReadersCommand([$this->newActor()->actorId()]);
        $bind = fn (): array => $this->dispatch($command);

        foreach (['first batch', 'second batch'] as $batch) {
            // As the worker does before each batch of hooks.
            $this->app->forgetScopedInstances();

            $this->assertCount(1, $this->queriesOn('actors', $bind), $batch);
            $this->assertCount(0, $this->queriesOn('actors', $bind), $batch);
        }
    }

    public function test_the_roots_of_a_command_are_locked_once_in_the_order_of_their_ids(): void
    {
        $this->actor();

        $first = $this->dispatch(new StockBoxCommand('Fiction'))->id;
        $second = $this->dispatch(new StockBoxCommand('History'))->id;

        $this->assertSame([$first, $second], Box::findReachable([$second, $first, $second])->keys()->all());

        $roots = RootRegistry::of([Box::class => [$second, $first, 'gone']]);

        $this->assertSame($second, $roots->findOrFail(Box::class, $second)->getKey());
        $this->assertTrue($roots->find(Box::class, 'gone')->isEmpty());
    }

    public function test_what_a_command_works_on_is_read_without_a_lock(): void
    {
        $this->actor();

        $box = $this->dispatch(new StockBoxCommand('Fiction'));
        $book = $this->dispatch(new ShelveBookCommand($box->id, 'Dune'));

        DB::enableQueryLog();

        $held = Box::findReachable([$box->id])->sole();

        Book::findUnder($held, $book->id);

        foreach (array_column(DB::getQueryLog(), 'query') as $query) {
            $this->assertStringNotContainsString(' for ', $query);
        }
    }
}

<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordTypeRegistry;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use Inertia\ResponseFactory;
use Inertia\Support\Header;

/**
 * Opens a page as its viewer does, with the newest records the viewer may see in its address, and reads which events each
 * live piece names to the browser. What the visit writes is taken back.
 */
final readonly class SentPageReader
{
    public function __construct(
        private Application $app,
        private Router $router,
        private Factory $guards,
        private RecordTypeRegistry $types,
        private ConnectionInterface $database,
    ) {}

    /**
     * The names of the events of each live piece; none for an address that needs a record the journal does not have.
     *
     * @param  class-string<JournalData>  $shown  the page, a card over it or what is around every page
     * @param  string  $path  the address with its open spots
     * @param  Actor  $viewer
     * @return Option<array<string, list<string>>>
     */
    public function eventsOf(string $shown, string $path, Actor $viewer): Option
    {
        $recorder = new ListenerRecorder($shown);

        $this->show($recorder, $path, $viewer);

        return $recorder->events;
    }

    /**
     * The live pieces with their sizes; none for an address that needs a record the journal does not have.
     *
     * @param  class-string<JournalData>  $shown
     * @param  string  $path
     * @param  Actor  $viewer
     * @return Option<list<LivePiece>>
     */
    public function piecesOf(string $shown, string $path, Actor $viewer): Option
    {
        $recorder = new ListenerRecorder($shown, measures: true);

        $this->show($recorder, $path, $viewer);

        return $recorder->measured;
    }

    /**
     * Opens the page at the path for the recorder; nothing when the path needs a record the journal does not have.
     */
    private function show(ListenerRecorder $recorder, string $path, Actor $viewer): void
    {
        foreach ($this->addressOf($path, $viewer) as $address) {
            $this->visit($recorder, $address, $viewer);
        }
    }

    /**
     * Opens the address with the recorder in the place of Inertia.
     */
    private function visit(ListenerRecorder $recorder, string $address, Actor $viewer): void
    {
        $inertia = $this->app->make(ResponseFactory::class);

        $this->app->instance(ResponseFactory::class, $recorder);

        $this->guards->guard()->setUser($viewer);

        $request = Request::create($address);

        $request->headers->set(Header::INERTIA, 'true');

        $this->database->beginTransaction();

        try {
            $this->app->make(Kernel::class)->handle($request);
        } finally {
            $this->database->rollBack();

            $this->forgetController();

            $this->app->instance(ResponseFactory::class, $inertia);
        }
    }

    /**
     * Has the route make its controller anew at the next visit, as this one holds the recorder.
     */
    private function forgetController(): void
    {
        foreach (Option::fromValue($this->router->current()) as $route) {
            $route->flushController();
        }
    }

    /**
     * The address with a record in each open spot; none when one is missing.
     *
     * @return Option<string>
     */
    private function addressOf(string $path, Actor $viewer): Option
    {
        preg_match_all('/([\w-]+)\/\{(\w+)\}/', $path, $placeholders, PREG_SET_ORDER);

        $address = $path;

        foreach ($placeholders as [$found, $list, $placeholder]) {
            $id = $this->newestIdOf($placeholder === 'record' ? Str::singular($list) : $placeholder, $viewer);

            if ($id->isEmpty()) {
                return new None();
            }

            $address = str_replace($found, "{$list}/{$id->get()}", $address);
        }

        return Option::fromValue($address);
    }

    /**
     * The newest record of the type the viewer may see.
     *
     * @return Option<string>
     */
    private function newestIdOf(string $type, Actor $viewer): Option
    {
        return $this->types->findClassOf($type)->flatMap(
            fn (string $class): Option => Option::fromValue(
                $this->types->queryShownTo($class, $viewer)->latest('id')->value('id'),
            ),
        );
    }
}

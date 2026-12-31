<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Drivers\Listeners\BuildImagesAtStart;
use App\Drivers\Listeners\SweepAtStart;
use App\Engine\Domains\RequestContainerListener;
use App\Http\Octane\LeftServiceRemover;
use App\Http\Octane\RequestTimeLimit;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * A server that keeps running makes a listener it only knows by its class in the app it started with, so what the
 * listener notes never reaches the request.
 */
#[WalkerTest]
final class ListenerContainerTest extends EngineTestCase
{
    /**
     * Those of the server itself, and those that run as a console command starts, where one app does everything.
     */
    private const array OF_THE_SERVER = [
        LeftServiceRemover::class,
        RequestTimeLimit::class,
        SweepAtStart::class,
        BuildImagesAtStart::class,
    ];

    public function test_every_listener_of_the_journal_is_made_for_the_request_it_runs_in(): void
    {
        $named = [];

        foreach ($this->app->make(Dispatcher::class)->getRawListeners() as $event => $listeners) {
            foreach ($listeners as $listener) {
                $class = is_array($listener) ? $listener[0] : $listener;

                if (is_string($class) && Str::startsWith($class, ['App\\', 'Domain\\'])) {
                    $named[$class] = $event;
                }
            }
        }

        $left = array_diff_key($named, array_flip(self::OF_THE_SERVER));

        $this->assertSame([], $left, 'Register each with '.RequestContainerListener::class.'::for().');
    }
}

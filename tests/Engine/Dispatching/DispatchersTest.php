<?php

declare(strict_types=1);

namespace Tests\Engine\Dispatching;

use App\Engine\Dispatching\Dispatchers;
use App\Engine\Dispatching\Exceptions\DispatcherRefused;
use Tests\Engine\Fixtures\Dispatching\Dispatchers\BusyDispatcher;
use Tests\Engine\Fixtures\Dispatching\Dispatchers\OpenDispatcher;
use Tests\Engine\Fixtures\Dispatching\Dispatchers\WorkerDispatcher;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Dispatchers::class)]
final class DispatchersTest extends EngineTestCase
{
    public function test_one_class_is_registered_under_each_key(): void
    {
        $dispatchers = $this->app->make(Dispatchers::class);

        $dispatchers->register(WorkerDispatcher::class, 'test.second');
        $dispatchers->register(WorkerDispatcher::class, 'test.first');

        $this->assertSame(['test.first', 'test.second'], $dispatchers->keys());
    }

    public function test_a_dispatcher_that_is_not_final_is_refused(): void
    {
        $this->expectExceptionObject(DispatcherRefused::notBare(OpenDispatcher::class));

        $this->app->make(Dispatchers::class)->register(OpenDispatcher::class, 'test.open');
    }

    public function test_a_dispatcher_with_work_of_its_own_is_refused(): void
    {
        $this->expectExceptionObject(DispatcherRefused::notBare(BusyDispatcher::class));

        $this->app->make(Dispatchers::class)->register(BusyDispatcher::class, 'test.busy');
    }

    public function test_a_key_is_taken_once(): void
    {
        $dispatchers = $this->app->make(Dispatchers::class);
        $dispatchers->register(WorkerDispatcher::class, 'test.first');

        $this->expectExceptionObject(DispatcherRefused::keyTaken(WorkerDispatcher::class, 'test.first'));

        $dispatchers->register(WorkerDispatcher::class, 'test.first');
    }

    public function test_no_dispatcher_comes_after_the_engine_started(): void
    {
        $dispatchers = $this->app->make(Dispatchers::class);
        $dispatchers->seal();

        $this->expectExceptionObject(DispatcherRefused::afterStart(WorkerDispatcher::class));

        $dispatchers->register(WorkerDispatcher::class, 'test.first');
    }
}

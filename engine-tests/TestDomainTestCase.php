<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Bus\HandlerRegistry;
use App\Engine\Domains\DomainRegistry;
use App\Engine\States\StateListeners;
use App\Engine\Testing\EngineTestCase;
use EngineTests\Fixtures\TestDomain;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The base of the engine's own tests: the engine with its test domain of shelves and books registered beside the
 * listed domains, and that domain's tables made for each test.
 */
abstract class TestDomainTestCase extends EngineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $registry = new DomainRegistry([TestDomain::class]);
        $this->app->instance(DomainRegistry::class, $registry);
        $this->app->instance(HandlerRegistry::class, new HandlerRegistry($registry));
        $this->app->forgetScopedInstances();
        $this->app->make(StateListeners::class)->listenOn($this->app->make(Dispatcher::class));

        Schema::create('engine_shelves', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('label');
            $table->timestampsTz();
        });

        Schema::create('engine_books', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('shelf_id')->constrained('engine_shelves')->cascadeOnDelete();
            $table->string('title');
            $table->timestampsTz();
        });
    }
}

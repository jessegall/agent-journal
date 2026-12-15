<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\HandlerRegistry;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Schema;
use Override;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\TestDomain;

/**
 * The base of the engine's own tests: the engine with its test domain of boxes and books registered beside the
 * listed domains, and that domain's tables made for each test.
 */
abstract class TestDomainTestCase extends EngineTestCase
{
    /**
     * A folder with no core domain in it, so a test runs only the domains it names.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $domains = new DomainRegistry([TestDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class), $this->app->make(SwitchedOffDomainReader::class), new NullLogger());

        $this->app->instance(DomainRegistry::class, $domains);
        $this->app->instance(HandlerRegistry::class, new HandlerRegistry($domains));

        $this->app->forgetScopedInstances();

        Schema::create('engine_boxes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('label');
            $table->timestampsTz();
        });

        Schema::create('engine_books', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('box_id')->constrained('engine_boxes')->cascadeOnDelete();
            $table->string('title');
            $table->timestampsTz();
        });
    }
}

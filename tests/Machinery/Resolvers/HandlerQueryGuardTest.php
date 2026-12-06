<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Eloquent\Exceptions\HandlerStartedQuery;
use App\Support\Eloquent\HandlerQueryGuard;
use App\Support\Eloquent\JournalBuilder;
use Tests\Fixtures\HandlerQueries\MarkedHandler;
use Tests\Fixtures\HandlerQueries\QueryingHandler;
use Tests\Fixtures\HandlerQueries\QueryingReader;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(HandlerQueryGuard::class)]
final class HandlerQueryGuardTest extends TestCase
{
    public function test_a_handler_that_starts_a_query_on_a_model_is_refused(): void
    {
        $handler = new QueryingHandler();

        $this->assertThrows($handler->startByQuery(...), HandlerStartedQuery::class);
        $this->assertThrows($handler->startByStaticCall(...), HandlerStartedQuery::class);
    }

    public function test_a_marked_handler_and_a_class_that_is_no_handler_may_start_a_query(): void
    {
        $this->assertInstanceOf(JournalBuilder::class, new MarkedHandler()->startByQuery());
        $this->assertInstanceOf(JournalBuilder::class, new QueryingReader()->startByQuery());
    }
}

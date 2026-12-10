<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Deprecated\Models\Support\Exceptions\HandlerStartedQuery;
use App\Deprecated\Models\Support\HandlerQueryGuard;
use App\Deprecated\Models\Support\JournalBuilder;
use Tests\Fixtures\HandlerQueries\QueryingHandler;
use Tests\Fixtures\HandlerQueries\QueryingReader;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

#[TestsMachinery(HandlerQueryGuard::class)]
final class HandlerQueryGuardTest extends TestCase
{
    public function test_a_handler_that_starts_a_query_on_a_model_is_refused(): void
    {
        $handler = new QueryingHandler();

        $this->assertThrows($handler->startByQuery(...), HandlerStartedQuery::class);
        $this->assertThrows($handler->startByStaticCall(...), HandlerStartedQuery::class);
    }

    public function test_a_class_that_is_no_handler_starts_a_query(): void
    {
        $this->assertInstanceOf(JournalBuilder::class, new QueryingReader()->startByQuery());
    }
}

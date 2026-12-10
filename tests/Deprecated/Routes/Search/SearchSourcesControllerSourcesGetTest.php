<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Search;

use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

/**
 * The palette's scope picker reads the sources whose name starts with what was typed.
 */
#[TestsRoute('GET', 'search.sources')]
final class SearchSourcesControllerSourcesGetTest extends RouteEntryTestCase
{
    public function test_a_prefix_no_source_starts_with_offers_none(): void
    {
        $call = $this->arrange($this->journal);

        $this->send($call, Caller::User)->assertOk()->assertJsonPath('sources', [])->assertJsonPath('prefix', 'zzqx');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)->query(['prefix' => 'zzqx']);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Routes\Search;

use App\Http\Requests\Search\PaletteSearchRequest;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

/**
 * The palette reads its search hits with the words in a header of their own, so they stay out of the address.
 */
#[TestsRoute('GET', 'search.hits')]
final class SearchHitsControllerHitsGetTest extends RouteEntryTestCase
{
    public function test_words_too_short_to_search_are_read_from_the_header_and_find_nothing(): void
    {
        $call = $this->arrange($this->journal);

        $response = $this->send($call, Caller::User)->assertOk();

        $response->assertJsonPath('hits', [])->assertJsonPath('continuation', null);
        $this->assertNotNull($response->json('reason'));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)->headers([PaletteSearchRequest::WORDS_HEADER => 'a']);
    }
}

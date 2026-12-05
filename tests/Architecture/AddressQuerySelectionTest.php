<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\AddressQueryReads;

/**
 * A page never decides what it shows from a query value: a chosen project, tab or record is its own route path, and
 * only the list query helpers read or write the query, for a list's search words, filter and page number (rule 157).
 */
final class AddressQuerySelectionTest extends TestCase
{
    private const string HOW_TO_FIX = 'Give the selection its own route path and visit it with a route helper (rule 157):';

    public function test_no_frontend_code_reads_a_selection_from_the_address_query(): void
    {
        $this->assertNoResults(new AddressQueryReads(base_path())->findings(), self::HOW_TO_FIX);
    }

    public function test_query_reads_are_found_in_core_and_domains_but_not_in_the_list_query_helper(): void
    {
        $this->assertSame(
            [
                'domain/Notes/resources/js/NoteTab.vue:3',
                'resources/js/composables/useChosenNote.ts:3',
            ],
            new AddressQueryReads(base_path('tests/Fixtures/AddressQueryReads'))->findings(),
        );
    }
}

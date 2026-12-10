<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\AddressQueryReadValidator;
use Tests\Architecture\TestCase;

/**
 * A page never decides what it shows from a query value: a chosen project, tab or record is its own route path, and
 * only the list query modules read or write the query, for a list's search words, filter and page number.
 */
final class AddressQuerySelectionTest extends TestCase
{
    private const string HOW_TO_FIX = 'Give the selection its own route path and visit it with a generated route:';

    public function test_no_frontend_code_reads_a_selection_from_the_address_query(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(AddressQueryReadValidator::class), self::HOW_TO_FIX);
    }

    public function test_query_reads_are_found_outside_the_list_query_module(): void
    {
        $this->assertSame(
            [
                'domain/Notes/resources/js/NoteTab.vue:3',
                'resources/js/composables/useSelectedNote.ts:3',
            ],
            self::fixtureFindings(),
        );
    }

    /**
     * The `path:line` of each query read in the frontend of the fixture folder.
     *
     * @return list<string>
     */
    private static function fixtureFindings(): array
    {
        $validator = new AddressQueryReadValidator(base_path('tests/Fixtures/AddressQueryReads'));

        return $validator->validate(ArchitectureTester::findingsByFile($validator, $validator->paths()));
    }
}

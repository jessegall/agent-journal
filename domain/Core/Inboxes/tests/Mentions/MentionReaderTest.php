<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mentions;

use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mentions\MentionReader;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MentionReader::class)]
final class MentionReaderTest extends EngineTestCase
{
    public function test_a_document_is_named_by_its_number_its_id_and_the_address_of_its_page(): void
    {
        $this->actor();

        $first = $this->document('First');
        $second = $this->document('Second');
        $third = $this->document('Third');
        $address = route('documents.show', $third->id);
        $missing = $third->number + 1000;

        $this->compareNames(
            [$first, $second, $third],
            "Read Document #{$first->number}, document:{$second->number} and {$address}.",
        );

        $this->compareNames([$first], "It is {$first->id}");

        $this->compareNames(
            [],
            "The docker {$first->number}, document {$first->number}.{$second->number} and document {$missing}.",
        );
    }

    #[DataProvider('closeNames')]
    public function test_a_document_is_named_by_words_close_to_its_title(string $title, string $message): void
    {
        $this->actor();

        $this->compareNames([$this->document($title)], $message);
    }

    /**
     * A title with a message that names it.
     *
     * @return array<string, array{string, string}>
     */
    public static function closeNames(): array
    {
        return [
            'alone, with a spelling mistake' => [
                'Harbour opening notes',
                'Can you read the harbor opening notes before lunch?',
            ],
            'after its kind' => ['Harbour opening notes', 'Open the document harbour-openning notes, please'],
            'before its kind' => ['Harbour', 'the harbour document'],
            'other capitals, accents and signs' => ['Coördinatie: café plan', 'see the COORDINATIE (cafe) plan'],
            'one word with a letter missing' => ['Harbour', 'the doc Habour'],
            'in quotes' => ['Notes', 'Have a look at "notes" today'],
            'with a forgotten word' => ['The harbour opening in spring', 'the doc harbour opening in spring'],
            'with a number' => ['Release 15 checklist', 'finish the release 15 checklist'],
        ];
    }

    #[DataProvider('unrelatedWords')]
    public function test_words_that_do_not_name_a_document_name_nothing(string $title, string $message): void
    {
        $this->actor();
        $this->document($title);

        $this->compareNames([], $message);
    }

    /**
     * A title with a message that does not name it.
     *
     * @return array<string, array{string, string}>
     */
    public static function unrelatedWords(): array
    {
        return [
            'one word alone' => ['Notes', 'I made some notes about it'],
            'another number' => ['Release 15 checklist', 'finish the document release 16 checklist'],
            'over two sentences' => ['Harbour opening notes', 'We left the harbour. Opening notes is quick'],
            'in a block of code' => ['Harbour opening notes', "```\nharbour opening notes\n```"],
            'a short name with a mistake' => ['Plan', 'the document plam'],
        ];
    }

    public function test_the_longest_name_takes_its_words(): void
    {
        $this->actor();

        $this->document('Harbour opening');

        $longest = $this->document('Harbour opening notes');

        $this->compareNames([$longest], 'Read the harbour opening notes');
    }

    public function test_a_name_two_records_have_names_neither_unless_their_kind_stands_beside_it(): void
    {
        $this->actor();

        $document = $this->document('Harbour opening notes');

        $this->domain(InboxesApi::class)->create(label: 'Harbour opening notes', members: [$this->current()->actor()]);

        $this->compareNames([], 'Read the harbour opening notes');
        $this->compareNames([$document], 'Read the document harbour opening notes');
    }

    public function test_a_message_without_an_id_or_a_number_asks_for_no_record_by_one(): void
    {
        $this->actor();

        $queries = [];
        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->compareNames([], 'Good morning');

        $this->assertNotSame([], $queries);
        $this->assertSame([], array_filter($queries, static fn (string $sql): bool => str_contains($sql, '0 = 1')));
    }

    /**
     * Compares the documents the message names with these, in any order.
     *
     * @param  list<DocumentResource>  $documents
     * @param  string  $message
     * @return void
     */
    private function compareNames(array $documents, string $message): void
    {
        $named = $this->app->make(MentionReader::class)->recordsIn($message);

        $expected = array_map(
            static fn (DocumentResource $document): string => RecordReference::to(
                Document::class,
                $document->id,
            )->toText(),
            $documents,
        );

        $written = array_map(static fn (RecordReference $record): string => $record->toText(), $named);

        $this->assertEqualsCanonicalizing($expected, $written);
    }

    /**
     * A document with the title.
     */
    private function document(string $title): DocumentResource
    {
        return $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: $title)));
    }
}

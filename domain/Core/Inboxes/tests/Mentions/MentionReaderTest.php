<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mentions;

use App\Engine\Records\RecordReference;
use Closure;
use Domain\Core\Inboxes\Mentions\MentionReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Fixtures\DockCards\BookmarkResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(MentionReader::class)]
final class MentionReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsBookmarks;
    use SeedsInbox;

    public function test_a_bookmark_is_named_by_its_number_its_id_and_the_address_of_its_page(): void
    {
        $this->actor();

        $first = $this->bookmark('First');
        $second = $this->bookmark('Second');
        $third = $this->bookmark('Third');
        $address = route('bookmarks.show', $third->id);
        $missing = $third->number + 1000;

        $this->compareNames(
            [$first, $second, $third],
            "Read Bookmark #{$first->number}, bookmark:{$second->number} and {$address}.",
        );

        $this->compareNames([$first], "It is {$first->id}");

        $this->compareNames(
            [],
            "The bookmarker {$first->number}, bookmark {$first->number}.{$second->number} and bookmark {$missing}.",
        );
    }

    #[DataProvider('closeNames')]
    public function test_a_bookmark_is_named_by_words_close_to_its_title(string $title, string $message): void
    {
        $this->actor();

        $this->compareNames([$this->bookmark($title)], $message);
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
            'after its kind' => ['Harbour opening notes', 'Open the bookmark harbour-openning notes, please'],
            'before its kind' => ['Harbour', 'the harbour bookmark'],
            'other capitals, accents and signs' => ['Coördinatie: café plan', 'see the COORDINATIE (cafe) plan'],
            'one word with a letter missing' => ['Harbour', 'the bookmark Habour'],
            'in quotes' => ['Notes', 'Have a look at "notes" today'],
            'with a forgotten word' => ['The harbour opening in spring', 'the bookmark harbour opening in spring'],
            'with a number' => ['Release 15 checklist', 'finish the release 15 checklist'],
        ];
    }

    #[DataProvider('unrelatedWords')]
    public function test_words_that_do_not_name_a_bookmark_name_nothing(string $title, string $message): void
    {
        $this->actor();
        $this->bookmark($title);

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
            'another number' => ['Release 15 checklist', 'finish the bookmark release 16 checklist'],
            'over two sentences' => ['Harbour opening notes', 'We left the harbour. Opening notes is quick'],
            'in a block of code' => ['Harbour opening notes', "```\nharbour opening notes\n```"],
            'a short name with a mistake' => ['Plan', 'the bookmark plam'],
        ];
    }

    public function test_the_longest_name_takes_its_words(): void
    {
        $this->actor();

        $this->bookmark('Harbour opening');

        $longest = $this->bookmark('Harbour opening notes');

        $this->compareNames([$longest], 'Read the harbour opening notes');
    }

    public function test_a_name_two_records_have_names_neither_unless_their_kind_stands_beside_it(): void
    {
        $this->actor();

        $bookmark = $this->bookmark('Harbour opening notes');

        $this->openInbox('Harbour opening notes', [$this->current()->actor()]);

        $this->compareNames([], 'Read the harbour opening notes');
        $this->compareNames([$bookmark], 'Read the bookmark harbour opening notes');
    }

    public function test_a_long_text_names_a_record_as_its_name_is_written_and_is_compared_with_no_other(): void
    {
        $this->actor();

        $bookmark = $this->bookmark('Harbour opening notes');
        $short = $this->bookmark('Map');
        $accented = $this->bookmark('Café  plan 1.5');

        $this->bookmark('Rules for the ferry');
        $this->bookmark('Harbour closing notes');

        $text = str_repeat('We looked at the wall and painted it again. ', 30);

        $this->compareNames(
            [$bookmark, $short, $accented],
            "{$text} Read the harbour opening notes, the bookmark Map and the bookmark Cafe plan 1.5.",
        );

        $plain = 'read the harbour opening notes the map and the cafe plan 1.5';
        $kept = Bookmark::query()->standingInText('title', $plain, 9)->pluck('title')->all();

        $this->assertEqualsCanonicalizing(['Harbour opening notes', 'Map', 'Café  plan 1.5'], $kept);
    }

    public function test_a_long_text_is_compared_with_the_names_that_begin_with_one_of_its_words_alone(): void
    {
        foreach (['Harbour notes', 'Ferry rules', 'Wall paint', 'Gate keys'] as $label) {
            $this->openInbox($label, [$this->actor()]);
        }

        $text = str_repeat('We looked at the roof and painted it again. ', 30).'Read the harbour notes.';
        $reader = $this->app->make(MentionReader::class);

        $this->assertSame(1, $this->recordsReadFrom('inboxes', static fn (): array => $reader->recordsIn($text)));
    }

    public function test_the_names_of_every_kind_of_record_are_asked_for_in_one_query(): void
    {
        $this->actor();

        $queries = $this->queriesOf(fn () => $this->compareNames([], 'Good morning'));

        $this->assertCount(1, $queries);
        $this->assertStringNotContainsString('0 = 1', $queries[0]);
    }

    public function test_a_message_too_short_for_a_name_asks_for_none(): void
    {
        $this->actor();

        $this->assertSame([], $this->queriesOf(fn () => $this->compareNames([], 'Yes. Go on!')));
    }

    public function test_a_short_message_still_names_a_record_with_its_kind_beside_it_or_in_quotes(): void
    {
        $this->actor();

        $bookmark = $this->bookmark('Map');

        $this->compareNames([$bookmark], 'bookmark Map');
        $this->compareNames([$bookmark], '"Map"?');
    }

    /**
     * The queries the work runs.
     *
     * @param  Closure(): void  $work
     * @return list<string>
     */
    private function queriesOf(Closure $work): array
    {
        $queries = [];

        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $work();

        return $queries;
    }

    /**
     * Compares the bookmarks the message names with these, in any order.
     *
     * @param  list<BookmarkResource>  $bookmarks
     * @param  string  $message
     * @return void
     */
    private function compareNames(array $bookmarks, string $message): void
    {
        $named = $this->app->make(MentionReader::class)->recordsIn($message);

        $expected = array_map(
            static fn (BookmarkResource $bookmark): string => RecordReference::to(
                Bookmark::class,
                $bookmark->id,
            )->toText(),
            $bookmarks,
        );

        $written = array_map(static fn (RecordReference $record): string => $record->toText(), $named);

        $this->assertEqualsCanonicalizing($expected, $written);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\PageObject;
use App\Http\Screens\ChildPageReader;
use App\Http\Screens\Dto\PageAddress;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\PageFamilies\BoardCardPage;
use Tests\Fixtures\PageFamilies\BoardShowPage;
use Tests\Fixtures\PageFamilies\BoardsIndexPage;
use Tests\Fixtures\PageFamilies\BoardTasksPage;
use Tests\Fixtures\PageFamilies\ClosedBoardsPage;
use Tests\Fixtures\PageFamilies\NoteShowPage;
use Tests\Fixtures\PageFamilies\NotesIndexPage;
use Tests\Fixtures\PageFamilies\RoomFloorPage;
use Tests\Fixtures\PageFamilies\RoomShowPage;
use Tests\Fixtures\PageFamilies\ShelfNotesPage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RoutesChildPages;

#[TestSubject(ChildPageReader::class)]
final class ChildPageReaderTest extends EngineTestCase
{
    use RoutesChildPages;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->routeChildPages();
    }

    /**
     * @return iterable<string, array{PageAddress, PageAddress, list<string>}>
     */
    public static function visits(): iterable
    {
        $list = self::address(BoardsIndexPage::class);
        $board = self::address(BoardShowPage::class, ['board' => '1']);
        $tasks = self::address(BoardTasksPage::class, ['board' => '1']);

        yield 'from a page to its child' => [$board, $tasks, ['results', 'header', 'members']];
        yield 'from a child back to its page' => [$tasks, $board, ['results', 'header', 'members']];

        yield 'from a child to a child below it' => [
            $tasks,
            self::address(BoardCardPage::class, [
                'board' => '1',
                'card' => '7',
            ]),
            ['results', 'header', 'members'],
        ];

        yield 'from one child to another one of the same kind' => [
            self::address(BoardCardPage::class, [
                'board' => '1',
                'card' => '7',
            ]),
            self::address(BoardCardPage::class, [
                'board' => '1',
                'card' => '8',
            ]),
            ['results', 'header', 'members'],
        ];

        $room = self::address(RoomShowPage::class, ['room' => '1']);
        $note = self::address(NoteShowPage::class, ['note' => '1']);

        $floor = self::address(RoomFloorPage::class, [
            'room' => '1',
            'floor' => '2',
        ]);

        yield 'within one root' => [$room, $floor, ['results']];
        yield 'from a child back to its root' => [$floor, $room, ['results']];
        yield 'to another root' => [$room, self::address(RoomShowPage::class, ['room' => '2']), []];
        yield 'from a child to another root' => [$floor, self::address(RoomShowPage::class, ['room' => '2']), []];
        yield 'to a root from a page of none' => [$note, $room, []];

        yield 'to the page that is shown' => [$board, $board, []];

        yield 'from the list to a record' => [$list, $board, ['results']];
        yield 'from a record back to the list' => [$board, $list, ['results']];
        yield 'to another record' => [$board, self::address(BoardShowPage::class, ['board' => '2']), ['results']];

        yield 'to the child of another record' => [
            $board,
            self::address(BoardTasksPage::class, ['board' => '2']),
            ['results'],
        ];

        yield 'to the list of other records, which shares only the open list layout' => [
            $list,
            self::address(NotesIndexPage::class),
            [],
        ];

        yield 'to a record of another kind' => [$board, self::address(NoteShowPage::class, ['note' => '1']), []];

        yield 'to another kind with a record of the same name' => [
            $board,
            self::address(NoteShowPage::class, ['board' => '1']),
            [],
        ];

        yield 'to a page that narrows the list' => [$list, self::address(ClosedBoardsPage::class), []];
        yield 'from a page that narrows the list' => [self::address(ClosedBoardsPage::class), $list, []];

        yield 'with the same filter' => [
            self::address(BoardsIndexPage::class, query: ['filter' => 'open']),
            self::address(BoardShowPage::class, ['board' => '1'], ['filter' => 'open']),
            ['results'],
        ];

        yield 'with another filter' => [$list, self::address(BoardsIndexPage::class, query: ['filter' => 'open']), []];

        yield 'to the second page of the list' => [
            $list,
            self::address(BoardsIndexPage::class, query: ['page' => '2']),
            [],
        ];

        yield 'without the record the props are about' => [
            self::address(BoardShowPage::class),
            self::address(BoardTasksPage::class),
            ['results'],
        ];
    }

    /**
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @param  list<string>  $names
     */
    #[DataProvider('visits')]
    public function test_the_browser_keeps_the_props_both_pages_have(
        PageAddress $shown,
        PageAddress $destination,
        array $names,
    ): void {
        $kept = $this->domain(ChildPageReader::class)->keptNamesBetween($shown, $destination);

        $this->assertEqualsCanonicalizing($names, $kept);
    }

    public function test_a_plain_value_is_always_sent(): void
    {
        $shown = self::address(BoardShowPage::class, ['board' => '1']);
        $destination = self::address(BoardTasksPage::class, ['board' => '1']);

        $kept = $this->domain(ChildPageReader::class)->keptNamesBetween($shown, $destination);

        $this->assertNotContains('frame', $kept);
        $this->assertNotContains('tasks', $kept);
    }

    public function test_the_browser_drops_what_only_the_shown_page_has(): void
    {
        $shown = self::address(BoardTasksPage::class, ['board' => '1']);
        $destination = self::address(BoardShowPage::class, ['board' => '1']);

        $reader = $this->domain(ChildPageReader::class);

        $this->assertEqualsCanonicalizing(['tasks', 'dialog'], $reader->droppedNamesBetween($shown, $destination));
        $this->assertSame(['dialog'], $reader->droppedNamesBetween($destination, $shown));
    }

    public function test_the_browser_drops_what_was_read_after_the_shown_page_opened(): void
    {
        $shown = self::address(ShelfNotesPage::class, ['shelf' => '1']);
        $destination = self::address(ShelfNotesPage::class, ['shelf' => '2']);

        $dropped = $this->domain(ChildPageReader::class)->droppedNamesBetween($shown, $destination);

        $this->assertEqualsCanonicalizing(['summary', 'details', 'optional', 'dialog'], $dropped);
    }

    public function test_a_list_that_grows_starts_anew_unless_it_is_kept(): void
    {
        $reader = $this->domain(ChildPageReader::class);

        $added = $reader->addedListsOf(ShelfNotesPage::class, []);
        $addedBesideList = $reader->addedListsOf(ShelfNotesPage::class, ['list']);

        $this->assertContains('list', $added);
        $this->assertContains('notes', $added);
        $this->assertNotContains('list', $addedBesideList);
        $this->assertContains('notes', $addedBesideList);
    }

    /**
     * The address of a page, with its route values and its query.
     *
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $routeValues
     * @param  array<string, string>  $query
     * @return PageAddress
     */
    private static function address(string $page, array $routeValues = [], array $query = []): PageAddress
    {
        return new PageAddress($page, $routeValues, $query);
    }
}

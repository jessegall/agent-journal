<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\PageObject;
use App\Http\Screens\Dto\PageAddress;
use App\Http\Screens\KeptValueReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\KeptProps\BoardCardPage;
use Tests\Fixtures\KeptProps\BoardShowPage;
use Tests\Fixtures\KeptProps\BoardsIndexPage;
use Tests\Fixtures\KeptProps\BoardTasksPage;
use Tests\Fixtures\KeptProps\ClosedBoardsPage;
use Tests\Fixtures\KeptProps\NoteShowPage;
use Tests\Fixtures\KeptProps\NotesIndexPage;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(KeptValueReader::class)]
final class KeptValueReaderTest extends EngineTestCase
{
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
    public function test_a_visit_leaves_out_the_marked_props_both_pages_have(
        PageAddress $shown,
        PageAddress $destination,
        array $names,
    ): void {
        $kept = $this->domain(KeptValueReader::class)->namesBetween($shown, $destination);

        $this->assertEqualsCanonicalizing($names, $kept);
    }

    public function test_a_prop_without_the_mark_is_always_sent(): void
    {
        $shown = self::address(BoardShowPage::class, ['board' => '1']);
        $destination = self::address(BoardTasksPage::class, ['board' => '1']);

        $kept = $this->domain(KeptValueReader::class)->namesBetween($shown, $destination);

        $this->assertNotContains('frame', $kept);
        $this->assertNotContains('tasks', $kept);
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

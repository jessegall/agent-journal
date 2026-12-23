<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Controllers\RenderPageController;
use App\Http\Pages\PageObject;
use Illuminate\Support\Facades\Route;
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
use Tests\Fixtures\PageFamilies\ShelfShowPage;

/**
 * Gives the pages of the child page fixtures their addresses.
 */
trait RoutesChildPages
{
    /**
     * Adds a route for every page of the fixtures.
     */
    protected function routeChildPages(): void
    {
        self::routePage('/test-boards', BoardsIndexPage::class);
        self::routePage('/test-boards-of/{user}', ClosedBoardsPage::class);
        self::routePage('/test-boards/{board}', BoardShowPage::class);
        self::routePage('/test-boards/{board}/tasks', BoardTasksPage::class);
        self::routePage('/test-boards/{board}/cards/{card}', BoardCardPage::class);
        self::routePage('/test-notes', NotesIndexPage::class);
        self::routePage('/test-notes/{note}', NoteShowPage::class);
        self::routePage('/test-rooms/{room}', RoomShowPage::class);
        self::routePage('/test-rooms/{room}/floors/{floor}', RoomFloorPage::class);
        self::routePage('/test-shelves/{shelf}', ShelfShowPage::class);
        self::routePage('/test-shelves/{shelf}/notes', ShelfNotesPage::class);
    }

    /**
     * Has the address draw the page.
     *
     * @param  string  $address
     * @param  class-string<PageObject>  $page
     */
    private static function routePage(string $address, string $page): void
    {
        Route::middleware('web')->get($address, RenderPageController::class)->defaults(RenderPageController::PAGE, $page);
    }
}

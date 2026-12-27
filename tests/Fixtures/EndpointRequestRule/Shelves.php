<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequestRule;

use App\Enums\Icon;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Attributes\Route as PageRoute;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelData\Attributes\FromContainer;

#[Scoped]
class ShelfRequest extends FormRequest {}

#[Scoped]
final class IndexShelfRequest extends ShelfRequest {}

#[Scoped]
final class OtherRequest extends FormRequest {}

final class ShowShelfRequest extends ShelfRequest {}

#[Scoped]
final class BorrowingShelfRequest extends ShelfRequest {}

#[PageRoute('/shelves', 'shelves.index')]
#[PageRequest(IndexShelfRequest::class)]
final class ShelfIndexPage extends PageObject {}

#[PageRoute('/shelves/missing', 'shelves.missing')]
final class MissingRequestPage extends PageObject {}

#[PageRoute('/shelves/wrong', 'shelves.wrong')]
#[PageRequest(OtherRequest::class)]
final class WrongFamilyPage extends PageObject {}

#[PageRoute('/shelves/unscoped', 'shelves.unscoped')]
#[PageRequest(ShowShelfRequest::class)]
final class UnscopedPage extends PageObject {}

final class StoreShelf
{
    public function __invoke(IndexShelfRequest $request): void {}
}

Route::post('/shelves', StoreShelf::class);

final class MoveShelf
{
    public function __invoke(): void {}
}

Route::prefix('/shelves')->group(static function (): void {
    Route::patch('/{shelf}', MoveShelf::class);
});

#[ParentPage(ShelfIndexPage::class)]
abstract class ShelfLayout extends PageObject {}

#[ChildScreen('details', 'shelves.details', 'Details', Icon::Page, 1)]
#[PageRequest(OtherRequest::class)]
final class ShelfDetailsPage extends ShelfLayout {}

#[PageRoute('/shelves/borrowing', 'shelves.borrowing')]
#[PageRequest(BorrowingShelfRequest::class)]
final class BorrowingPage extends PageObject
{
    #[FromContainer(OtherRequest::class)]
    public OtherRequest $borrowed;

    #[FromContainer(ShelfRequest::class)]
    public ShelfRequest $shared;
}

<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Http\Pages;

use Acme\TestLibrary\Shelves\Http\Requests\ShelvesIndexRequest;
use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every shelf, the newest first.
 *
 * @extends ListPageLayout<Shelf>
 */
#[TypeScript]
#[PageRequest(ShelvesIndexRequest::class)]
#[Route('/test-library/shelves', 'test-library.shelves')]
final class ShelvesIndexPage extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_library_shelves.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Shelf::newestFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lines, __('test_library_shelves.empty.title'), __('test_library_shelves.empty.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function topComponent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'components/shelves/ShelfHeading'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('test-library.shelves');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function wayLine(): string
    {
        return __('test_library_shelves.way');
    }
}

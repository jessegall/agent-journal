<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Http\Pages;

use Acme\TestLibrary\Loans\Http\Requests\LoansIndexRequest;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every loan, the newest first.
 *
 * @extends ListPageLayout<Loan>
 */
#[TypeScript]
#[PageRequest(LoansIndexRequest::class)]
#[Route('/test-library/loans', 'test-library.loans')]
final class LoansIndexPage extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_library_loans.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Loan::newestFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lines, __('test_library_loans.empty.title'), __('test_library_loans.empty.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('test-library.loans');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function wayLine(): string
    {
        return __('test_library_loans.way');
    }
}

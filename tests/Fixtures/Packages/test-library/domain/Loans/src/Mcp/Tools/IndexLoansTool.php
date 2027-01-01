<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Mcp\Tools;

use Acme\TestLibrary\Loans\Http\Filters\LoanListFilter;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Mcp\IndexTool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Loan>
 */
#[Name(self::NAME)]
#[Description('test_library_loans.tools.index.description')]
final class IndexLoansTool extends IndexTool
{
    public const string NAME = 'test_library_loans_index';

    protected bool $isNumbered = false;

    #[Override]
    protected function query(Request $request): Builder
    {
        return Loan::query()->newestFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'loan' => $record->id,
            'title' => $record->title,
            'priority' => $record->priority(),
            'holder' => $record->holder_actor_id->getOrElse(''),
            'isRequested' => $record->is_requested,
            'isReturned' => $record->returned_at->isDefined(),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return LoanListFilter::class;
    }
}

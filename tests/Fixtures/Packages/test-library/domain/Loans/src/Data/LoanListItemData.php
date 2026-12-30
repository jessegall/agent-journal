<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Data;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Data\ExtensionIcon;
use App\Http\Data\ListPageItemData;

/**
 * A loan as an item of its list.
 */
final class LoanListItemData extends ListPageItemData
{
    /**
     * The title, leading to the list.
     */
    public static function fromLoan(Loan $loan): ListPageItemData
    {
        $icon = new ExtensionIcon('test-library:shelf');

        return self::atRoute($loan->id, $loan->title, $icon, 'test-library.loans');
    }
}

<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Data;

use App\Engine\Data\ExtensionIcon;
use App\Http\Data\ListPageItemData;
use Extension\TestLibrary\Loans\Models\Loan;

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

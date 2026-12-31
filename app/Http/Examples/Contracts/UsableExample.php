<?php

declare(strict_types=1);

namespace App\Http\Examples\Contracts;

use App\Http\Data\DialogReferenceData;

/**
 * An example a user can take over: its bar offers Use example, which leaves the example and opens a dialog on the page itself.
 */
interface UsableExample extends PageExample
{
    /**
     * The dialog that shows what comes, which the page has to name too.
     */
    public function useDialog(): DialogReferenceData;
}

<?php

declare(strict_types=1);

namespace App\Http\Responses\Contracts;

use Illuminate\Http\RedirectResponse;

/**
 * The answer to a page's action: back to the page, with a notice the frame shows as a toast.
 */
interface PageActionResponder
{
    /**
     * Goes back to the page without a notice.
     */
    public function back(): RedirectResponse;

    /**
     * Goes back to the page and shows the notice.
     */
    public function backWithNotice(string $notice): RedirectResponse;

    /**
     * Goes back and shows the notice, for an action that deleted the record; from the record's own page, which is gone, it
     * goes to the list above it.
     */
    public function afterDelete(string $recordId, string $notice): RedirectResponse;

    /**
     * Goes to another page and shows the notice, such as the page of the record the action created.
     */
    public function redirectWithNotice(string $address, string $notice): RedirectResponse;
}

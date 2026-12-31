<?php

declare(strict_types=1);

namespace App\Http\Responses\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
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
     * Goes back to the page with a value for it to read this once, under the name.
     */
    public function backWithValue(string $name, mixed $value): RedirectResponse;

    /**
     * Goes back to the page and shows the notice.
     *
     * @param  Option<string>|string  $notice
     * @return RedirectResponse
     */
    public function backWithNotice(Option|string $notice): RedirectResponse;

    /**
     * Goes back to the page and shows the notice, with the reference of the record the action created for the form to go
     * on with.
     *
     * @param  string  $reference
     * @param  Option<string>|string  $notice
     * @return RedirectResponse
     */
    public function backWithCreated(string $reference, Option|string $notice): RedirectResponse;

    /**
     * Goes back and shows the notice, for an action that deleted the record; from the record's own page, which is gone, it
     * goes to the list above it.
     *
     * @param  string  $recordId
     * @param  Option<string>|string  $notice
     * @return RedirectResponse
     */
    public function afterDelete(string $recordId, Option|string $notice): RedirectResponse;

    /**
     * Goes to another page and shows the notice, such as the page of the record the action created.
     *
     * @param  string  $address
     * @param  Option<string>|string  $notice
     * @return RedirectResponse
     */
    public function redirectWithNotice(string $address, Option|string $notice): RedirectResponse;

    /**
     * Back to the page, with the dialog open over it, read with the values.
     *
     * @param  DialogReferenceData  $dialog
     * @param  array<string, string>  $values
     * @return RedirectResponse
     */
    public function backWithDialog(DialogReferenceData $dialog, array $values = []): RedirectResponse;

    /**
     * Goes to another page with the dialog open over it, for a browser that comes back from another site.
     */
    public function redirectWithDialog(string $address, DialogReferenceData $dialog): RedirectResponse;

    /**
     * Puts the action beside the notice the next page shows, such as one that takes back what the notice says.
     */
    public function offer(PageActionData $action): void;
}

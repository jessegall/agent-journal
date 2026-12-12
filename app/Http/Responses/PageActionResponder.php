<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * The answer to a page's action: back to the page, with a notice the frame shows as a toast.
 */
final readonly class PageActionResponder
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Goes back to the page without a notice.
     */
    public function back(): RedirectResponse
    {
        return $this->redirect->back();
    }

    /**
     * Goes back to the page and shows the notice.
     */
    public function backWithNotice(string $notice): RedirectResponse
    {
        $this->inertia->flash(self::NOTICE, $notice);

        return $this->redirect->back();
    }

    /**
     * Goes back to the page with an error under the form's field, for an action the record refused.
     */
    public function backWithError(string $field, string $error): RedirectResponse
    {
        return $this->redirect->back()->withErrors([$field => $error]);
    }

    /**
     * Goes where the action names after it, a page of the journal such as the list after a delete, or back, and shows
     * the notice.
     */
    public function afterAction(Request $request, string $notice): RedirectResponse
    {
        $after = $request->string('after')->toString();
        $isJournalPage = str_starts_with($after, '/') && ! str_starts_with($after, '//');

        if ($isJournalPage) {
            return $this->redirectWithNotice($after, $notice);
        }

        return $this->backWithNotice($notice);
    }

    /**
     * Goes to another page and shows the notice, for an action that removed the record the page showed.
     */
    public function redirectWithNotice(string $address, string $notice): RedirectResponse
    {
        $this->inertia->flash(self::NOTICE, $notice);

        return $this->redirect->to($address);
    }
}

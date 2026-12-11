<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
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
     * Goes to another page and shows the notice, for an action that removed the record the page showed.
     */
    public function toWithNotice(string $address, string $notice): RedirectResponse
    {
        $this->inertia->flash(self::NOTICE, $notice);

        return $this->redirect->to($address);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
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
     * Goes back and shows the notice, for an action that deleted the record; from the record's own page, which is gone, it
     * goes to the list above it.
     */
    public function afterDelete(string $recordId, string $notice): RedirectResponse
    {
        $previous = $this->redirect->getUrlGenerator()->previousPath();
        $record = "/{$recordId}";

        if (! Str::contains($previous, $record)) {
            return $this->backWithNotice($notice);
        }

        $list = Str::before($previous, $record);

        return $this->redirectWithNotice($list, $notice);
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

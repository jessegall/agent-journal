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
}

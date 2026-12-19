<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\Options\Option;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
use Inertia\ResponseFactory;
use Override;

/**
 * The answer to a page's action: back to the page, with a notice the frame shows as a toast.
 */
final readonly class PageActionResponder implements Contracts\PageActionResponder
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
     * {@inheritDoc}
     */
    #[Override]
    public function back(): RedirectResponse
    {
        return $this->redirect->back();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function backWithNotice(string $notice): RedirectResponse
    {
        $this->flash($notice);

        return $this->redirect->back();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
     * {@inheritDoc}
     */
    #[Override]
    public function redirectWithNotice(string $address, string $notice): RedirectResponse
    {
        $this->flash($notice);

        return $this->redirect->to($address);
    }

    /**
     * Shows the notice on the next page; an empty one is not shown.
     */
    private function flash(string $notice): void
    {
        foreach (Option::fromValue($notice) as $shown) {
            $this->inertia->flash(self::NOTICE, $shown);
        }
    }
}

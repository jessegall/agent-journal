<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * How a page action answers: a redirect back to the page it came from, with its flash, so the page reloads only the
 * props it asked for and keeps its open state, or on to the page the action made. A refusal needs nothing here: Inertia maps it to the page's errors.
 */
final readonly class PageActionResponses
{
    /**
     * The flash key of the notice the shell's toast region shows.
     */
    public const string NOTICE = 'notice';

    public function __construct(private ResponseFactory $inertia, private Redirector $redirect) {}

    /**
     * Back to the page with nothing flashed: the reload the page asked for shows what changed.
     */
    public function back(): RedirectResponse
    {
        return $this->inertia->back(303);
    }

    /**
     * Back to the page, with a notice the toast region shows once.
     */
    public function backWithNotice(string $notice): RedirectResponse
    {
        return $this->inertia->flash(self::NOTICE, $notice)->back(303);
    }

    /**
     * To another page, such as the step a setup moved to.
     */
    public function to(string $url): RedirectResponse
    {
        return $this->redirect->to($url, 303);
    }

    /**
     * To another page, with a notice it shows as a toast, such as why the page asked for could not open.
     */
    public function toWithNotice(string $url, string $notice): RedirectResponse
    {
        $this->inertia->flash(self::NOTICE, $notice);

        return $this->redirect->to($url, 303);
    }

    /**
     * Back to the page, with a value the form reads from its own answer, such as the id of what it made.
     */
    public function backWith(string $key, mixed $value): RedirectResponse
    {
        return $this->inertia->flash($key, $value)->back(303);
    }

    /**
     * Back to the page with one value flashed for it, and a notice the toast region shows once.
     */
    public function backWithAndNotice(string $key, mixed $value, string $notice): RedirectResponse
    {
        return $this->inertia->flash($key, $value)->flash(self::NOTICE, $notice)->back(303);
    }

    /**
     * On to the page the action made, such as a new agent's conversation, with one value flashed for it.
     */
    public function onToWith(string $address, string $key, mixed $value): RedirectResponse
    {
        $this->inertia->flash($key, $value);

        return $this->redirect->to($address, 303);
    }
}

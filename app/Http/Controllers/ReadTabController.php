<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReadTabRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Inertia\Response;
use Inertia\ResponseFactory;
use Inertia\Support\Header;

/**
 * Sends what a browser tab keeps over every page, such as the chats that stand open: the shared values the request names.
 * It has an address of its own, so the browser goes on reading it while the viewer goes to another page.
 */
final readonly class ReadTabController
{
    /**
     * The name the answer has in place of that of a page; nothing draws it.
     */
    public const string COMPONENT = 'tab';

    public function __construct(private ResponseFactory $inertia, private Redirector $redirect) {}

    /**
     * Sends the values named; a browser that opens the address itself goes to the first page.
     *
     * @param  ReadTabRequest  $request
     * @param  Request  $sent  the request as it came in, which Inertia answers
     * @return Response|RedirectResponse
     */
    public function __invoke(ReadTabRequest $request, Request $sent): Response|RedirectResponse
    {
        if (! $request->namesValues()) {
            return $this->redirect->to('/');
        }

        // Inertia leaves out what a request does not name only when it names the component too, here that of the page shown.
        $sent->headers->set(Header::PARTIAL_COMPONENT, self::COMPONENT);

        return $this->inertia->render(self::COMPONENT);
    }
}

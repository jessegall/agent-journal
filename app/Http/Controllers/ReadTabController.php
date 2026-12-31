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
 * Sends the shared values the request names: what a browser tab keeps over every page, such as its open chats.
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
     * @param  Request  $sent  the request Inertia answers; it stands first, or Laravel leaves it out
     * @param  ReadTabRequest  $request
     * @return Response|RedirectResponse
     */
    public function __invoke(Request $sent, ReadTabRequest $request): Response|RedirectResponse
    {
        if (! $request->namesValues()) {
            return $this->redirect->to('/');
        }

        $this->keepVersionOf($sent);

        // Inertia sends only the named values when the request names the same component as the answer.
        $sent->headers->set(Header::PARTIAL_COMPONENT, self::COMPONENT);

        return $this->inertia->render(self::COMPONENT);
    }

    /**
     * Answers a page that is kept apart, as KeepsPageApart does with a mark behind the version, under its own version. Any
     * other makes Inertia load that page whole, which then reads this address again.
     */
    private function keepVersionOf(Request $sent): void
    {
        $shown = $sent->headers->get(Header::VERSION, '');

        if (str_starts_with($shown, "{$this->inertia->getVersion()}-")) {
            $this->inertia->version($shown);
        }
    }
}

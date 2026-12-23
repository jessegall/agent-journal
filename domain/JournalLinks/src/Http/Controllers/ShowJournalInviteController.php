<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use Domain\JournalLinks\Http\Requests\JournalInviteShowRequest;
use Illuminate\Http\Response;
use Illuminate\View\Factory;

/**
 * What a person sees who opens the link of an invite in a browser: what to do with it. It uses nothing up and says the
 * same for every code, so it tells nobody whether an invite exists.
 */
final readonly class ShowJournalInviteController
{
    /**
     * The view.
     */
    private const string VIEW = 'resources/views/journal-invite.blade.php';

    public function __construct(private Factory $views) {}

    /**
     * Answers the page, which no browser keeps.
     */
    public function __invoke(JournalInviteShowRequest $request): Response
    {
        $page = $this->views->file(dirname(__DIR__, 3).'/'.self::VIEW)->render();

        return new Response($page, Response::HTTP_OK, [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use Domain\JournalLinks\Http\Requests\JournalLinkStoreRequest;
use Domain\JournalLinks\Support\InvitePreviewer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Shows the signed-in user which chat a pasted link opens.
 */
final readonly class PreviewJournalController
{
    /**
     * The name the invite is flashed under, for the page to show.
     */
    public const string READ = 'journalInvite';

    public function __construct(
        private InvitePreviewer $invites,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Asks the other journal and goes back to the page with what it said.
     */
    public function __invoke(JournalLinkStoreRequest $request): RedirectResponse
    {
        $this->inertia->flash(self::READ, $this->invites->preview($request->joining())->toArray());

        return $this->redirect->back();
    }
}

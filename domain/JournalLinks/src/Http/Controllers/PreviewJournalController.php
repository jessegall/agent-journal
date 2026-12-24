<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Http\Requests\JournalLinkStoreRequest;
use Domain\JournalLinks\Support\InvitePreviewer;
use Illuminate\Http\RedirectResponse;

/**
 * Shows the signed-in user which chat a pasted link opens.
 */
final readonly class PreviewJournalController
{
    /**
     * What the page reads the invite by, once.
     */
    public const string READ = 'readJournalInvite';

    public function __construct(private InvitePreviewer $invites, private PageActionResponder $responses) {}

    /**
     * Reads the invite from the other journal and goes back to the page with it.
     */
    public function __invoke(JournalLinkStoreRequest $request): RedirectResponse
    {
        $preview = $this->invites->preview($request->joining());

        return $this->responses->backWithValue(self::READ, $preview->toArray());
    }
}

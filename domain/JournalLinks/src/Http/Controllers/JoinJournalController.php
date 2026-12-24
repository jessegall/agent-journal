<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\ChatDomain;
use Domain\JournalLinks\Http\Requests\JournalLinkStoreRequest;
use Domain\JournalLinks\Support\JournalJoiner;
use Illuminate\Http\RedirectResponse;

/**
 * Joins the journal of a link the signed-in user pasted.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class JoinJournalController
{
    public function __construct(private JournalJoiner $journals, private PageActionResponder $responses) {}

    /**
     * Joins, and goes to the new chat.
     */
    public function __invoke(JournalLinkStoreRequest $request): RedirectResponse
    {
        $link = $this->journals->join($request->joining());

        $chatHref = route('chats.show', $link->inboxId->get());
        $notice = __('journal-links.link.joined', ['journal' => $link->journalName]);

        return $this->responses->redirectWithNotice($chatHref, $notice);
    }
}

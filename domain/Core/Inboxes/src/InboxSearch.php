<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Finds the inbox records whose label holds the words.
 */
final readonly class InboxSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Inbox::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * The search hit for an inbox.
     */
    private static function hitOf(Inbox $inbox): SearchHit
    {
        return SearchHit::of($inbox, 'inboxes.show', $inbox->label);
    }
}

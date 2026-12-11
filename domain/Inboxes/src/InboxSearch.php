<?php

declare(strict_types=1);

namespace Domain\Inboxes;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Inboxes\Models\Inbox;
use PhpOption\None;

/**
 * Finds the inbox records whose label holds the words.
 */
final readonly class InboxSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $inboxRecords = Inbox::query()->containingWords($words)->limit($limit)->get();

        return array_values($inboxRecords->map(self::hitOf(...))->all());
    }

    /**
     * The search hit for an inbox.
     */
    private static function hitOf(Inbox $inbox): SearchHit
    {
        $address = route('inboxes.show', $inbox->id);
        $record = RecordReference::of($inbox);

        return new SearchHit(
            $record,
            $inbox->label,
            None::create(),
            $address,
        );
    }
}

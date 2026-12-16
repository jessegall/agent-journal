<?php

declare(strict_types=1);

namespace Domain\Memory\Marks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Models\ChatMark;
use Override;

/**
 * Opens the mark of a saved or edited memory: the text as it was saved, for the agent the memory belongs to only.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MemoryDialog implements MarkDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function version(): int
    {
        return 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ChatMark $mark, Actor $viewer, array $payload): MarkDialogData
    {
        $text = $payload['text'] ?? null;
        $isReadable = $viewer->getKey() === $mark->actor_id && is_int($payload['number'] ?? null) && is_string($text);

        if (! $isReadable) {
            return MarkDialogData::unavailable($mark);
        }

        $fact = ChatMarkDetailData::from(['label' => __('memory.mark.text'), 'value' => $text]);

        return MarkDialogData::facts($mark, [$fact]);
    }
}

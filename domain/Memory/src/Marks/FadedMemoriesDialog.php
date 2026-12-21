<?php

declare(strict_types=1);

namespace Domain\Memory\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Dialogs\Enums\DialogHeight;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Resources\ChatMarkResource;
use Override;

/**
 * Opens the mark of the memories a compaction faded: each with its old and new weight, for everyone who reads the chat.
 */
#[OpensAtHeight(DialogHeight::Tall)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class FadedMemoriesDialog implements MarkDialog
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
    public function read(ChatMarkResource $mark, array $payload): MarkDialogData
    {
        $memories = $payload['memories'] ?? null;

        if (! is_array($memories)) {
            return MarkDialogData::unavailable($mark);
        }

        return MarkDialogData::facts($mark, $memories);
    }
}

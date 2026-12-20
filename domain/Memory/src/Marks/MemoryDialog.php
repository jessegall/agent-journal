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
 * Opens the mark of a saved or edited memory: the text as it was saved, for everyone who reads the chat.
 */
#[OpensAtHeight(DialogHeight::Middle)]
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
    public function read(ChatMarkResource $mark, array $payload): MarkDialogData
    {
        $text = $payload['text'] ?? null;
        $isReadable = is_int($payload['number'] ?? null) && is_string($text);

        if (! $isReadable) {
            return MarkDialogData::unavailable($mark);
        }

        $label = __('memory.mark.text');

        return MarkDialogData::facts($mark, [$label => $text]);
    }
}

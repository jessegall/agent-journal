<?php

declare(strict_types=1);

namespace Domain\Memory\Marks;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Http\Dialogs\Enums\DialogHeight;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Memory\Data\FadedMemoriesMarkData;
use Domain\Memory\Dto\FadedMemory;
use Override;

/**
 * Opens the mark of the memories a compaction faded: each with its old and new weight, for everyone who reads the chat.
 */
#[OpensAtHeight(DialogHeight::Tall)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class FadedMemoriesDialog implements MarkDialog
{
    /**
     * The component that draws the memories.
     */
    private const string COMPONENT = 'exports/FadedMemoriesMark';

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
        // A mark written before the list was drawn keeps a line of text for each memory.
        $lines = $payload['memories'] ?? null;

        if (is_array($lines)) {
            return MarkDialogData::facts($mark, $lines);
        }

        $faded = $payload['faded'] ?? null;

        if (! is_array($faded)) {
            return MarkDialogData::unavailable($mark);
        }

        $component = PageComponentData::ofPage(self::class, self::COMPONENT);
        $memories = FadedMemoriesMarkData::ofMemories(array_map(FadedMemory::fromMark(...), array_values($faded)));

        return MarkDialogData::content($mark, $component, $memories, new None());
    }
}

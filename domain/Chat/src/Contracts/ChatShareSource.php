<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\ShareSectionData;

/**
 * A second way to share a chat, which another domain offers in the dialog that shares it.
 */
interface ChatShareSource
{
    /**
     * The way for the chat; none when the acting user cannot share it that way.
     *
     * @param  string  $chatId
     * @return Option<ShareSectionData>
     */
    public function sectionFor(string $chatId): Option;
}

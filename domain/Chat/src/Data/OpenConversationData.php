<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The conversation of a chat that stands open in a window over any page, with the values the chat's own page has too.
 */
#[TypeScript]
final class OpenConversationData extends JournalData
{
    use HasConversation;
}

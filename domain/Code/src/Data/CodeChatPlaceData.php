<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the editor sends what is written about the code: the chosen chat, and where another one is chosen.
 */
#[TypeScript]
final class CodeChatPlaceData extends JournalData
{
    /**
     * @param  Option<CodeChatData>  $chosen  none while no chat is chosen
     * @param  string  $chooseHref
     * @param  string  $sendHref  where a comment on lines is sent, with the chat as `inbox`
     * @param  list<string>  $sharedIds  the chats shared with another journal, which cannot be chosen
     * @param  string  $newChatHref
     */
    public function __construct(
        public readonly Option $chosen,
        public readonly string $chooseHref,
        public readonly string $sendHref,
        public readonly array $sharedIds,
        public readonly string $newChatHref,
    ) {}
}

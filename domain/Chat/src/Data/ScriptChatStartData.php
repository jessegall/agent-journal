<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageNoticeData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Chat tab of a script nobody talked about yet: what it is for, and the box whose first message starts the chat, or
 * the way to an account when there is none.
 */
#[TypeScript]
final class ScriptChatStartData extends JournalData
{
    public function __construct(
        public readonly PageNoticeData $notice,
        public readonly string $placeholder,
        public readonly string $sendLabel,
        public readonly string $url,
        public readonly bool $hasAccount,
        public readonly string $addAccountLabel,
        public readonly string $addAccountHref,
    ) {}
}

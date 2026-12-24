<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message from elsewhere no agent answers before the user lets it, with the action that does.
 */
#[TypeScript]
final class ChatHeldMessageData extends JournalData
{
    /**
     * @param  string  $messageId
     * @param  PageActionData  $answer
     */
    public function __construct(public readonly string $messageId, public readonly PageActionData $answer) {}
}

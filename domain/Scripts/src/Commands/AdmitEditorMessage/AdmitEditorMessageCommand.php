<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdmitEditorMessage;

use App\Bus\Attributes\HandledBy;
use Domain\Scripts\ScriptCommand;

/**
 * Keeps an editor binding alive after a message went through its inbox, and lets the owner's save through when the
 * message carries one; only posting in an editor's chat and an editor's closing words run it.
 *
 * @extends ScriptCommand<null>
 */
#[HandledBy(AdmitEditorMessageHandler::class)]
final readonly class AdmitEditorMessageCommand extends ScriptCommand
{
    public function __construct(
        public string $agentId,
        public string $bindingId,
        public string|null $messageId = null,
        public int|null $saveVersion = null,
    ) {}
}

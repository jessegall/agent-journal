<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Marks\StartedChatMark;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes in the chat of the run that its agent started another chat, with the title of that chat, which opens it.
 */
#[DisplayOnly]
final readonly class MarkStartedChat implements Job
{
    /**
     * @param  string  $inboxId
     * @param  string  $title
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(
        public string $inboxId,
        public string $title,
        public Option $origin = new None(),
    ) {}

    /**
     * Writes the mark; nothing for a chat started outside a run.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            $chat->mark(
                $origin,
                self::class,
                StartChatTool::class,
                $this->inboxId,
                StartedChatMark::KEY,
                $this->title,
                openedRecord: new Some(RecordReference::to(Inbox::class, $this->inboxId)),
            );
        }
    }
}

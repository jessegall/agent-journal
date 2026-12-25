<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Contracts\ToolIndex;
use Domain\JournalLinks\Models\JournalLink;

/**
 * What an agent may do about a chat with another journal in which its user lets it only talk: read that chat and answer
 * there, and take in what the journal itself requests. Everything else is refused, so the words of someone from
 * elsewhere can make it do nothing.
 */
final readonly class OnlyTalk
{
    public function __construct(private LinkedJournalsCache $links, private ToolIndex $tools) {}

    /**
     * Whether agents only talk in the chat of the inbox: it is shared with another journal, and the user did not let
     * them work there.
     */
    public function holdsIn(string $inboxId): bool
    {
        return $this->links->isAnyLinked() && JournalLink::query()->forInbox($inboxId)->onlyTalking()->exists();
    }

    /**
     * Whether the tool is refused to an agent that only talks in the chat.
     */
    public function refuses(HookCall $call, string $inboxId): bool
    {
        if ($call->isToolSearch) {
            return false;
        }

        return $call->toolName
            ->filter(static fn (): bool => $call->toolType->is(ToolType::Journal))
            ->map(JournalTool::nameOf(...))
            ->flatMap($this->tools->classNamed(...))
            ->flatMap(SafeWithOutsiders::findOn(...))
            ->filter(self::isAllowed(?, $call, $inboxId))
            ->isEmpty();
    }

    /**
     * Whether a tool with the mark may be used: always, or only on this chat for one that has to name it.
     */
    private static function isAllowed(SafeWithOutsiders $mark, HookCall $call, string $inboxId): bool
    {
        return ! $mark->onlyOnThatChat || $call->isJournalToolWith($inboxId);
    }

    /**
     * What the agent reads when a tool is refused.
     */
    public static function refusalIn(string $inboxId): string
    {
        return __('journal-links.prompts.only_talk', ['inbox' => $inboxId]);
    }
}

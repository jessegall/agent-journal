<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use Domain\JournalLinks\Models\JournalLink;

/**
 * What an agent may do about a chat with another journal in which its user lets it only talk: read that chat and answer
 * there, and take in what the journal itself asks of it. Everything else is refused, so the words of someone from
 * elsewhere can make it do nothing.
 */
final readonly class OnlyTalk
{
    /**
     * The tools that read the chat and answer in it, each only when it names that chat.
     */
    private const array CHAT_TOOLS = [
        'messages_create',
        'messages_index',
        'messages_read',
        'message_reactions_add',
        'uploads_read',
    ];

    /**
     * The tools the journal itself has an agent use, which change nothing for anyone else.
     */
    private const array OWN_TOOLS = ['overview_read', 'skills_read', 'memory_weigh'];

    public function __construct(private LinkedJournalsCache $links) {}

    /**
     * Whether agents only talk in the chat of the inbox: it is shared with another journal, and the user did not let them
     * work there.
     */
    public function holdsIn(string $inboxId): bool
    {
        return $this->links->isAnyLinked() && JournalLink::query()->forInbox($inboxId)->onlyTalking()->exists();
    }

    /**
     * Whether the tool is refused to an agent that only talks in the chat.
     */
    public static function refuses(HookCall $call, string $inboxId): bool
    {
        if ($call->isToolSearch) {
            return false;
        }

        $name = $call->toolName
            ->filter(static fn (): bool => $call->toolType->is(ToolType::Journal))
            ->map(JournalTool::nameOf(...))
            ->getOrElse('');

        return match (true) {
            in_array($name, self::OWN_TOOLS, true) => false,
            in_array($name, self::CHAT_TOOLS, true) => ! $call->isJournalToolWith($inboxId),
            default => true,
        };
    }

    /**
     * What the agent reads when a tool is refused.
     */
    public static function refusalIn(string $inboxId): string
    {
        return __('journal-links.prompts.only_talk', ['inbox' => $inboxId]);
    }
}

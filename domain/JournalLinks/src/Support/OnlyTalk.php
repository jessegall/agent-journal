<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Mcp\Attributes\SafeWithOutsiders;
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
     * The rules for an agent whose turn is about the chat: while it only talks there, every tool that does more is
     * refused; one that has to name the chat is refused when it names another.
     *
     * @param  string  $inboxId
     * @return list<ToolRuleData>
     */
    public function rulesIn(string $inboxId): array
    {
        if (! $this->holdsIn($inboxId)) {
            return [];
        }

        return $this->rulesFor($inboxId);
    }

    /**
     * The rules that refuse every tool that does more than talk about the chat.
     *
     * @param  string  $inboxId
     * @return list<ToolRuleData>
     */
    public function rulesFor(string $inboxId): array
    {
        $safe = $this->tools->namesWith(SafeWithOutsiders::class);
        $fields = $this->chatFieldsOf($safe);

        $doesMore = ToolConditionData::everyTool()
            ->exceptToolSearch()
            ->exceptJournalTools(array_values(array_diff($safe, array_keys($fields))))
            ->exceptGiven($fields, [$inboxId, "inbox:{$inboxId}"]);

        return [ToolRuleData::deny($doesMore, self::refusalIn($inboxId))];
    }

    /**
     * The field that has to name the chat, for each of the tools that may be used only for the chat the agent talks in.
     *
     * @param  list<string>  $tools
     * @return array<string, string>
     */
    private function chatFieldsOf(array $tools): array
    {
        $fields = [];

        foreach ($tools as $tool) {
            foreach ($this->tools->classNamed($tool)->flatMap(SafeWithOutsiders::findOn(...)) as $mark) {
                foreach ($mark->chatField as $field) {
                    $fields[$tool] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * What the agent reads when a tool is refused.
     */
    private static function refusalIn(string $inboxId): string
    {
        $work = __('journal-links.work.is_work_allowed');

        return __('journal-links.prompts.only_talk', [
            'inbox' => $inboxId,
            'work' => $work,
        ]);
    }
}

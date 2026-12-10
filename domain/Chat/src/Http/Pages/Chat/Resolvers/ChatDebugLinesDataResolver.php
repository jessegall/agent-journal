<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Data\AgentLogLineData;
use Domain\Chat\Http\Support\ConversationPager;
use Domain\Chat\Http\Support\SelectedChat;
use Domain\Chat\Models\Chat;
use Illuminate\Container\Attributes\Scoped;

/**
 * The log lines of the shown chat's agent session, read only when the viewer asks for the diagnostics.
 *
 * @extends PageDataResolver<list<AgentLogLineData>>
 */
#[Scoped]
final class ChatDebugLinesDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SelectedChat $selected,
        private readonly ConversationPager $pages,
    ) {}

    /**
     * @return list<AgentLogLineData>
     */
    protected function resolveValue(): array
    {
        return $this->selected->chat()
            ->map(fn (Chat $chat) => $this->pages->debugLinesOf($this->selected->agentIn($chat)))
            ->getOrElse([]);
    }
}

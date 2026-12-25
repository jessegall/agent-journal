<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Override;

/**
 * What the chat's agent is writing when its page opens, to which the page adds the words that follow; none while the
 * agent is not at work.
 *
 * @implements PageResolver<Option<ChatAgentTextData>>
 */
final readonly class ChatAgentTextResolver implements PageResolver
{
    public function __construct(
        private ConversationChat $chat,
        private AgentTextFeed $feed,
        private DriverRunStore $runs,
    ) {}

    /**
     * @return Option<ChatAgentTextData>
     */
    #[Override]
    public function resolve(): Option
    {
        $subject = InboxSubject::of($this->chat->record()->id);

        return $this->runs->findFirst(DriverRunFilters::bySubjects($subject)->working())
            ->map(static fn (DriverRunContract $run): RunOrigin => $run->origin())
            ->flatMap($this->feed->textOf(...));
    }
}

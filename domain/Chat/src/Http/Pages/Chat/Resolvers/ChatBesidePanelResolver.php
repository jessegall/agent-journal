<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Chat\Data\ChatBesidePanel;
use Domain\Chat\Http\Requests\ConversationRequest;

/**
 * The agent's panel the chat page's address opens beside the chat, or none.
 *
 * @extends Resolver<ChatBesidePanel|null>
 */
final class ChatBesidePanelResolver extends Resolver
{
    public function __construct(private readonly ConversationRequest $request) {}

    public function resolve(): ChatBesidePanel|null
    {
        $panel = $this->request->besidePanel();

        if ($panel === null) {
            return null;
        }

        return ChatBesidePanel::from(['panel' => $panel, 'agentId' => $this->request->besideAgentId()]);
    }
}

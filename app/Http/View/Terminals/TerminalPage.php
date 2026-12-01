<?php

declare(strict_types=1);

namespace App\Http\View\Terminals;

use App\Terminals\Data\TerminalWindowData;
use App\Web\Contracts\AgentConversationAddress;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The terminal page of one agent: the agent whose screen it watches, and the way back to the viewer's conversation
 * with it, none while no domain offers conversations.
 */
#[TypeScript]
final class TerminalPage extends Data
{
    public readonly TerminalWindowData $terminal;

    public readonly string|null $conversationUrl;

    public function __construct(
        // ----------[ Input ]----------

        #[Hidden]
        public readonly string $agentId,

        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(AgentConversationAddress::class)]
        public readonly AgentConversationAddress $conversations,
    ) {
        $this->terminal = TerminalWindowData::build()->agentId($this->agentId)->finish();
        $this->conversationUrl = $this->conversations->address($this->agentId);
    }
}

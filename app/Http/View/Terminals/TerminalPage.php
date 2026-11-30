<?php

declare(strict_types=1);

namespace App\Http\View\Terminals;

use App\Terminals\Data\TerminalWindowData;
use App\Web\Contracts\AgentChatAddress;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The terminal page of one agent: the agent whose screen it watches, and the way back to the viewer's chat with it,
 * none while no domain offers chats.
 */
#[TypeScript]
final class TerminalPage extends Data
{
    public readonly TerminalWindowData $terminal;

    public readonly string|null $chatUrl;

    public function __construct(
        // ----------[ Input ]----------

        #[Hidden]
        public readonly string $agentId,

        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(AgentChatAddress::class)]
        public readonly AgentChatAddress $chats,
    ) {
        $this->terminal = TerminalWindowData::build()->agentId($this->agentId)->finish();
        $this->chatUrl = $this->chats->address($this->agentId);
    }
}

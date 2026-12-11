<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\DriverRunStore;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatSubject;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * Reads the terminal panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatActivityData>>
 */
final readonly class ChatTerminalDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private DriverRunStore $runs) {}

    /**
     * The commands the chat's agents ran, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function resolve(): array
    {
        $inboxId = $this->request->recordId();

        $calls = $this->runs->toolCallsOfType(ChatSubject::PREFIX, $inboxId, ToolType::Shell);

        return array_values(ChatActivityData::collect($calls));
    }
}

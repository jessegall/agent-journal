<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dtos\DriverRunToolCall;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatSubject;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * Reads the terminal panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatTerminalLineData>>
 */
final readonly class ChatTerminalDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private DriverRunStore $runs) {}

    /**
     * The commands the chat's agents ran and the files they read, the newest last, as a terminal fills.
     *
     * @return list<ChatTerminalLineData>
     */
    public function resolve(): array
    {
        $subject = ChatSubject::of($this->request->recordId());

        $calls = $this->runs->toolCallsOfTypes($subject, [ToolType::Shell, ToolType::Read]);

        $shown = array_filter($calls, self::namesWhatItDid(...));
        $newestLast = array_reverse($shown);

        return array_values(ChatTerminalLineData::collect($newestLast));
    }

    /**
     * Whether the call says which command it ran or which file it read; one that only loads a tool does not.
     */
    private static function namesWhatItDid(DriverRunToolCall $call): bool
    {
        return $call->request->detail->isDefined();
    }
}

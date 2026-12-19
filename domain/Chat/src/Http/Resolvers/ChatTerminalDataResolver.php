<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Menus\TerminalCommandMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Override;

/**
 * Reads the terminal panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatTerminalLineData>>
 */
final readonly class ChatTerminalDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private DriverRunStore $runs,
        private ProcessReader $processes,
    ) {}

    /**
     * The commands the chat's agents ran, the processes they started and the files they read, the newest last, as a terminal fills.
     *
     * @return list<ChatTerminalLineData>
     */
    #[Override]
    public function resolve(): array
    {
        $subject = $this->request->runSubject();

        $calls = $this->runs->toolCallsOfTypes($subject, TerminalCommandMenu::TOOL_TYPES);

        $shown = array_filter($calls, self::namesWhatItDid(...));
        $processes = $this->processes->inBackgroundOf($subject);

        $lines = self::inOrder(array_merge($shown, $processes));

        $inboxId = $this->request->recordId();

        return array_map(
            static fn (ChatTerminalLineData $line): ChatTerminalLineData => $line->withContextMenu(
                TerminalCommandMenu::referenceTo($inboxId, $line->key),
            ),
            $lines,
        );
    }

    /**
     * The lines in the order each started, which is the order of their keys.
     *
     * @param  array<DriverRunToolCall|ProcessResource>  $started
     * @return list<ChatTerminalLineData>
     */
    private static function inOrder(array $started): array
    {
        $lines = ChatTerminalLineData::collect($started);

        return collect($lines)->sortBy('key')->values()->all();
    }

    /**
     * Whether the call says which command it ran or which file it read; one that only loads a tool does not.
     */
    private static function namesWhatItDid(DriverRunToolCall $call): bool
    {
        return $call->request->detail->isDefined();
    }
}

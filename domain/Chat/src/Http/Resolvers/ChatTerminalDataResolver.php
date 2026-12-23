<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Events\ProcessEvent;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Menus\TerminalCommandMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Override;

/**
 * Reads the terminal panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatTerminalLineData>>
 */
final readonly class ChatTerminalDataResolver implements PageResolver, PlacedResolver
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

        $shown = array_filter($calls, static fn (DriverRunToolCall $call): bool => $call->hasDetail());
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
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }

    /**
     * The broadcasts after which the lines are read again: something happens in the chat, or a process of one of its
     * members starts, moves on or ends.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $members = array_map(
            static fn (string $actorId): RecordReference => new RecordReference('actor', $actorId),
            $this->request->record()->memberActorIds(),
        );

        return [
            ...DataResolver::broadcastNamesAt(ChatPageLayout::STEP_EVENTS, [$this->place()]),
            ...DataResolver::broadcastNamesAt([ProcessEvent::class], $members),
        ];
    }

    /**
     * The lines in the order each started, which is the order of their keys.
     *
     * @param  array<DriverRunToolCall|ProcessResource>  $started
     * @return list<ChatTerminalLineData>
     */
    private static function inOrder(array $started): array
    {
        $lines = array_values(ChatTerminalLineData::collect($started));

        usort($lines, static fn (ChatTerminalLineData $first, ChatTerminalLineData $second): int => strcmp(
            $first->key,
            $second->key,
        ));

        return $lines;
    }
}

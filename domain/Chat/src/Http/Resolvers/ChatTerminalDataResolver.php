<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Http\Menus\TerminalCommandMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatTerminalReader;
use Domain\Core\Inboxes\Events\InboxEvent;
use Override;

/**
 * Reads the terminal panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatTerminalLineData>>
 */
final readonly class ChatTerminalDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(private ChatRequest $request, private ChatTerminalReader $terminal) {}

    /**
     * The commands the chat's agents ran, the processes they started and the files they read, the newest last, as a terminal fills.
     *
     * @return list<ChatTerminalLineData>
     */
    #[Override]
    public function resolve(): array
    {
        return array_map($this->withMenu(...), $this->terminal->linesOf($this->request->runSubject()));
    }

    /**
     * What the lines the viewer opened printed.
     *
     * @return list<TerminalOutputData>
     */
    public function outputs(): array
    {
        return $this->terminal->outputsOf($this->request->runSubject(), $this->request->terminalOutputKeys());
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
     * The broadcasts after which the lines are read again: an agent takes a step in the chat, the chat gets another member,
     * or a process of one of them starts, moves on or ends.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $members = array_map(
            RecordReference::toActor(...),
            $this->request->record()->memberActorIds(),
        );

        return [
            ...DataResolver::broadcastNamesAt([InboxEvent::class, ChatStepEvent::class], [$this->place()]),
            ...DataResolver::broadcastNamesAt([ProcessEvent::class], $members),
        ];
    }

    /**
     * The line with the menu it has in this chat.
     */
    private function withMenu(ChatTerminalLineData $line): ChatTerminalLineData
    {
        return $line->withContextMenu(TerminalCommandMenu::referenceTo($this->request->recordId(), $line->key));
    }
}

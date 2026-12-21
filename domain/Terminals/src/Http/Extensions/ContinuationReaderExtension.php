<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The terminals that wait to go on with a conversation of a project, added to the project's reader: each with its chat,
 * its machine and the code it shows, and Allow.
 */
final readonly class ContinuationReaderExtension implements ReaderExtension
{
    public function __construct(private ChatAgentReader $chatAgents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if ($record->isOf(Project::class)) {
            return $this->withContinuationsOf($reader, $record->id);
        }

        return $reader;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(Project::class)) {
            return [TerminalChatEvent::class];
        }

        return [];
    }

    /**
     * The reader with a section of the terminals that wait to go on with a chat of the project, when there are any.
     */
    private function withContinuationsOf(RecordReaderData $reader, string $projectId): RecordReaderData
    {
        $lines = $this->linesIn($projectId);

        if ($lines === []) {
            return $reader;
        }

        return $reader->withSection(__('terminals.continuation.section'), $lines);
    }

    /**
     * A line for each terminal that waits to go on with a chat of the project, with its code and Allow.
     *
     * @param  string  $projectId
     * @return list<ReaderLineData>
     */
    public function linesIn(string $projectId): array
    {
        $chats = TerminalChat::query()->forProject($projectId)->waitingToContinue()->get()->values()->all();

        if ($chats === []) {
            return [];
        }

        $agents = $this->chatAgents->agentsOf($chats);
        $lines = [];

        foreach ($chats as $chat) {
            $name = $agents[$chat->agent_actor_id]->name;

            $lines = [...$lines, ...$this->linesOf($chat, $name)];
        }

        return $lines;
    }

    /**
     * The line of a waiting terminal; none when the chat holds no code or machine of a terminal.
     *
     * @param  TerminalChat  $chat
     * @param  string  $name
     * @return list<ReaderLineData>
     */
    private function linesOf(TerminalChat $chat, string $name): array
    {
        $lines = [];

        foreach ($chat->continue_code as $code) {
            foreach ($chat->continue_machine as $machine) {
                $lines[] = $this->lineOf($chat, $name, $code, $machine);
            }
        }

        return $lines;
    }

    /**
     * One waiting terminal: the chat it goes on with and its machine, the code it shows, and Allow.
     */
    private function lineOf(TerminalChat $chat, string $name, string $code, string $machine): ReaderLineData
    {
        $text = __('terminals.continuation.line', [
            'chat' => $name,
            'machine' => $machine,
        ]);

        $note = __('terminals.continuation.code', ['code' => $code]);
        $label = __('terminals.continuation.allow');
        $values = ['continueCode' => $code];
        $action = PageActionData::ofCommand($label, AllowTerminalChatContinuationCommand::class, $chat->id, $values);

        return ReaderLineData::withAction($text, $note, $action);
    }
}

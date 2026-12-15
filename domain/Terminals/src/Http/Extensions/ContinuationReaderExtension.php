<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The terminals that wait to go on with a conversation of a project, added to the project's reader: each with its chat,
 * its machine and the code it shows, and Allow.
 */
final readonly class ContinuationReaderExtension implements ReaderExtension
{
    public function __construct(
        private RecordTypeRegistry $types,
        private ActorsApi $actors,
        private AgentsApi $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        $isProject = $this->types->findClassOf($record->type)->getOrElse('') === Project::class;

        if (! $isProject) {
            return $reader;
        }

        return $this->withContinuationsOf($reader, $record->id);
    }

    /**
     * The reader with a section of the terminals that wait to go on with a chat of the project, when there are any.
     */
    private function withContinuationsOf(RecordReaderData $reader, string $projectId): RecordReaderData
    {
        $chats = TerminalChat::query()->ofProject($projectId)->waitingToContinue()->get()->all();

        if ($chats === []) {
            return $reader;
        }

        $chatLines = array_map($this->lineOf(...), $chats);
        $lines = array_values($chatLines);

        return $reader->withSection(__('terminals.continuation.section'), $lines);
    }

    /**
     * One waiting terminal: the chat it goes on with and its machine, the code it shows, and Allow.
     */
    private function lineOf(TerminalChat $chat): ReaderLineData
    {
        $actor = $this->actors->findOrFail($chat->agent_actor_id);
        $name = $this->agents->forActor($actor)->get()->name;

        $text = __('terminals.continuation.line', [
            'chat' => $name,
            'machine' => $chat->continue_machine->getOrElse(''),
        ]);

        $code = $chat->continue_code->getOrElse('');
        $note = __('terminals.continuation.code', ['code' => $code]);
        $label = __('terminals.continuation.allow');
        $values = ['continueCode' => $code];
        $action = PageActionData::ofCommand($label, AllowTerminalChatContinuationCommand::class, $chat->id, $values);

        return ReaderLineData::withAction($text, $note, $action);
    }
}

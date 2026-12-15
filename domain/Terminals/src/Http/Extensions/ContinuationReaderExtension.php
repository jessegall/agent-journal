<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Core\Agents\AgentsApi;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The terminals that wait to go on with a conversation of a project, added to the project's reader: each with its chat,
 * its machine and the code it shows, and Allow.
 */
final readonly class ContinuationReaderExtension implements ReaderExtension
{
    public function __construct(private AgentsApi $agents) {}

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
    public function invalidatedBy(RecordReference $record): array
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
        $chats = TerminalChat::query()->ofProject($projectId)->waitingToContinue()->get()->values()->all();

        if ($chats === []) {
            return $reader;
        }

        $names = $this->namesOf($chats);
        $lines = [];

        foreach ($chats as $chat) {
            $lines[] = $this->lineOf($chat, $names[$chat->agent_actor_id] ?? '');
        }

        return $reader->withSection(__('terminals.continuation.section'), $lines);
    }

    /**
     * The agent names of the chats, by actor id.
     *
     * @param  list<TerminalChat>  $chats
     * @return array<string, string>
     */
    private function namesOf(array $chats): array
    {
        $actorIds = array_values(array_unique(array_map(self::agentActorIdOf(...), $chats)));

        return $this->agents->forActorIds($actorIds)->pluck('name', 'actor_id')->all();
    }

    /**
     * The actor of the chat's agent.
     */
    private static function agentActorIdOf(TerminalChat $chat): string
    {
        return $chat->agent_actor_id;
    }

    /**
     * One waiting terminal: the chat it goes on with and its machine, the code it shows, and Allow.
     */
    private function lineOf(TerminalChat $chat, string $name): ReaderLineData
    {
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

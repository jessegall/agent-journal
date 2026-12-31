<?php

declare(strict_types=1);

namespace Domain\TestExtension\States;

use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\RefusedCommandData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\HeldLine;
use Domain\Core\Agents\AgentActorType;
use Domain\TestExtension\Events\NoteCreated;
use Domain\TestExtension\Models\Note;
use Generator;
use Override;

/**
 * Holds pushes to main for the example extension's agents, and notifies an agent once that its note is kept.
 */
#[State(AgentActorType::class, 'test-extension.notes', isRoot: true)]
final class NotesRootState extends ActorState implements ToolRuleSource
{
    /**
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $command = RefusedCommandData::from([
            'program' => 'git',
            'words' => ['push', '*', 'main'],
            'reason' => __('test_extension.prompts.push_main'),
        ]);

        return [ToolRuleData::refusedCommands([$command])];
    }

    /**
     * Notifies the agent with its next step that the note it made is kept, and holds one that asked a question until it
     * wrote the answer. A WakeLine would also start an idle agent.
     *
     * @param  NoteCreated  $event
     * @return Generator<mixed, HeldLine|QuestionNoteState>
     */
    #[ForActor('actorId')]
    public function onNoteCreated(NoteCreated $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new HeldLine(RecordReference::to(Note::class, $event->noteId)->toText(), __('test_extension.prompts.note_kept'));

            if ($event->isQuestion) {
                yield new QuestionNoteState();
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteDropOut;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Data\DroppedOutData;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Core\Agents\Enums\DropOutReason;
use Domain\Core\Agents\Events\AgentDroppedOut;
use Domain\Core\Agents\Events\GoalRestartGivenUp;
use Domain\Core\Agents\Jobs\GiveUpDroppedAgent;
use Domain\Core\Agents\Jobs\RestartDroppedAgent;
use Domain\Core\Agents\Models\AgentRestart;
use Domain\Core\Agents\Support\AgentWorkReader;
use Domain\Core\Agents\Support\RestartableAgentReader;
use Generator;

#[Handles(NoteDropOutCommand::class)]
final readonly class NoteDropOutHandler extends CommandHandler
{
    public function __construct(private RestartableAgentReader $agents, private AgentWorkReader $work) {}

    /**
     * Plans the next try for an agent that had work, and after the last one says that it did not come back.
     *
     * @param  NoteDropOutCommand  $command
     * @return Generator<int, BusMessage>
     */
    public function handle(NoteDropOutCommand $command): Generator
    {
        if ($this->agents->agentOf($command->actorId)->isDefined()) {
            $works = $this->work->loudWorkOf($command->actorId);

            if ($works === []) {
                AgentRestart::query()->forActorId($command->actorId)->delete();

                return;
            }

            yield from $this->note($command, $works);
        }
    }

    /**
     * Keeps the drop-out, and plans a try or gives the agent up.
     *
     * @param  NoteDropOutCommand  $command
     * @param  list<OpenWork>  $works
     * @return Generator<int, BusMessage>
     */
    private function note(NoteDropOutCommand $command, array $works): Generator
    {
        $actorId = $command->actorId;
        $records = array_map(static fn (OpenWork $work): RecordReference => $work->record, $works);
        $rules = array_map(static fn (OpenWork $work) => $work->rule, $works);

        usort($rules, static fn ($one, $other): int => count($other->pauses) <=> count($one->pauses));

        $restart = AgentRestart::ofDroppedOut($actorId);
        $pauses = $rules[0]->pauses;
        $hasTryLeft = $restart->tries < count($pauses);
        $now = now();

        $data = DroppedOutData::from([
            'runId' => $command->runId,
            'records' => array_map(static fn (RecordReference $record): string => $record->toText(), $records),
            'dueAt' => Option::when(
                $hasTryLeft,
                static fn (): string => $now->addSeconds($pauses[$restart->tries])->toIso8601String(),
            ),
            'givenUpAt' => Option::when(! $hasTryLeft, static fn (): string => $now->toIso8601String()),
        ]);

        $restart->dropOut($data);

        if ($hasTryLeft) {
            yield new AgentDroppedOut($actorId, $records, DropOutReason::TurnCutOff);

            yield new RestartDroppedAgent($actorId)->delay($pauses[$restart->tries]);

            return;
        }

        yield new GiveUpDroppedAgent($actorId, $restart->tries);

        foreach ($works as $work) {
            if ($work->isGoal) {
                yield new GoalRestartGivenUp($work->record);
            }
        }
    }
}

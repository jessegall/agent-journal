<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Events\ProcessEvent;
use App\Engine\Shell\Models\Process;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Domain\Chat\Data\CommandCardData;
use Domain\Core\Agents\InboxSubject;
use Override;

/**
 * The card of a command an agent ran, read with the end of each output at once.
 */
#[ReloadSignal(ProcessEvent::class)]
#[CardOf(Process::class, CommandCardData::class, showsOnlyWhereMarked: true)]
final readonly class CommandCard extends RecordCard
{
    /**
     * How many lines of its output a card shows at most.
     */
    private const int LINES_LIMIT = 100;

    public function __construct(private ProcessReader $processes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $processes = $this->processes->endsOf($recordIds);
        $runsById = self::runsOf($processes);
        $now = CarbonImmutable::now();
        $cards = [];

        foreach ($processes as $observation) {
            $cards[$observation->process->id] = self::cardOf($observation, $runsById, $now);
        }

        return $cards;
    }

    /**
     * The address of the process in the panel beside the chat.
     */
    public static function addressOf(string $inboxId, string $processId): string
    {
        return route('chats.terminal.show', [
            'inbox' => $inboxId,
            'record' => $processId,
        ]);
    }

    /**
     * The driver run of each process, by its id.
     *
     * @param  array<array-key, ProcessObservation>  $processes
     * @return array<string, DriverRun>
     */
    private static function runsOf(array $processes): array
    {
        $runIds = array_map(
            static fn (ProcessObservation $observation): string => $observation->process->runId,
            $processes,
        );

        return DriverRun::query()->findMany($runIds)->keyBy('id')->all();
    }

    /**
     * The card of the process, opening the process beside its run's chat.
     *
     * @param  ProcessObservation  $observation
     * @param  array<string, DriverRun>  $runsById
     * @param  CarbonInterface  $now
     * @return CommandCardData
     */
    private static function cardOf(
        ProcessObservation $observation,
        array $runsById,
        CarbonInterface $now,
    ): CommandCardData {
        $run = Option::fromValue($runsById[$observation->process->runId] ?? null);
        $href = self::panelOf($observation->process->id, $run);

        return CommandCardData::ofObservation($observation->withLastLines(self::LINES_LIMIT), $href, $now);
    }

    /**
     * The address the card's name goes to: the process beside the chat its run worked in, or the chats.
     *
     * @param  string  $processId
     * @param  Option<DriverRun>  $run
     * @return string
     */
    private static function panelOf(string $processId, Option $run = new None()): string
    {
        return $run->flatMap(self::inboxIdOf(...))
            ->map(self::addressOf(?, $processId))
            ->getOrCall(static fn (): string => route('chats.index'));
    }

    /**
     * The chat the run worked in; none for a run of anything else.
     *
     * @param  DriverRun  $run
     * @return Option<string>
     */
    private static function inboxIdOf(DriverRun $run): Option
    {
        return InboxSubject::inboxIdOf($run->subject);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessOrigin;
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
        $now = CarbonImmutable::now();
        $cards = [];

        foreach ($processes as $observation) {
            $cards[$observation->process->id] = self::cardOf($observation, $now);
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
     * The card of the process, opening the process beside its chat, or the chats for one no chat shows.
     */
    private static function cardOf(ProcessObservation $observation, CarbonInterface $now): CommandCardData
    {
        $href = $observation->origin
            ->flatMap(static fn (ProcessOrigin $origin): Option => InboxSubject::inboxIdOf($origin->subject))
            ->map(self::addressOf(?, $observation->process->id))
            ->getOrCall(static fn (): string => route('chats.index'));

        return CommandCardData::ofObservation($observation->withLastLines(self::LINES_LIMIT), $href, $now);
    }
}

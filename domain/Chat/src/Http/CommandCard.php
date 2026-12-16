<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Events\ProcessEvent;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Pages\Contracts\RecordCard;
use Domain\Chat\Data\CommandCardData;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Core\Agents\Turns\InboxSubject;
use Override;
use PhpOption\Option;

/**
 * The card of a command an agent ran, read with the end of each output at once.
 */
final readonly class CommandCard implements RecordCard
{
    public function __construct(private ProcessReader $processes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function recordClass(): string
    {
        return Process::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $processes = $this->processes->endsOf($recordIds);
        $runIds = array_column($processes, 'runId');
        $runs = DriverRun::query()->findMany($runIds);
        $runsById = $runs->keyBy('id')->all();
        $cards = [];

        foreach ($processes as $process) {
            $cards[$process->id] = self::cardOf($process, $runsById);
        }

        return $cards;
    }

    /**
     * The card of the process, opening the terminal of its run's chat.
     *
     * @param  ProcessResource  $process
     * @param  array<string, DriverRun>  $runsById
     * @return CommandCardData
     */
    private static function cardOf(ProcessResource $process, array $runsById): CommandCardData
    {
        $run = Option::fromValue($runsById[$process->runId] ?? null);
        $href = self::panelOf($run);

        return CommandCardData::ofProcess($process, $href);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            ProcessEvent::class,
        ];
    }

    /**
     * The address the card's Open goes to: the terminal of the chat the command's run worked in, or the chats.
     *
     * @param  Option<DriverRun>  $run
     * @return string
     */
    private static function panelOf(Option $run): string
    {
        $inboxId = $run->flatMap(self::inboxIdOf(...));

        return $inboxId->map(self::terminalOf(...))->getOrCall(static fn (): string => route('chats.index'));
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

    /**
     * The terminal panel of the chat.
     */
    private static function terminalOf(string $inboxId): string
    {
        return route(ChatTerminalPage::route(), ['inbox' => $inboxId]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function showsOnlyWhereMarked(): bool
    {
        return true;
    }
}

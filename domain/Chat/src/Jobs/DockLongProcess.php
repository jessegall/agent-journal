<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Offers a command to the dock five seconds after it started, when it still runs or ran that long.
 */
final readonly class DockLongProcess implements BusMessage, ShouldQueue
{
    /**
     * The seconds a command runs before it shows by itself.
     */
    public const int SECONDS = 5;

    public function __construct(public string $processId, public string $inboxId, public int $delay = self::SECONDS) {}

    /**
     * Offers the command when it still runs or ran at least five seconds; nothing for one that ended sooner or is gone.
     */
    public function handle(CommandBus $commands): void
    {
        $process = Process::query()->find($this->processId);
        $ranLong = $process !== null && $process->hasRunFor(self::SECONDS);

        if (! $ranLong) {
            return;
        }

        $record = RecordReference::to(Process::class, $this->processId)->toText();

        $commands->dispatch(new OfferDockItemCommand($this->inboxId, OfferDockItemData::from(['record' => $record])));
    }
}

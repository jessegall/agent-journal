<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\QueueSlotHolder;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Resources\ProcessResource;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ProcessMemoryData;
use App\Http\Data\ReaderStateData;
use Carbon\CarbonInterface;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a command an agent ran: its name or command line, whether it runs, the end of its output and Stop.
 */
#[TypeScript]
final class CommandCardData extends RecordCardData
{
    private const string BODY = 'exports/CommandCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  Icon  $icon  the icon of the command's type
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  string  $command
     * @param  string  $emptyText
     * @param  bool  $isRunning
     * @param  Option<string>  $output  none while it printed nothing
     */
    public function __construct(
        string $label,
        string $title,
        Icon $icon,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly string $command,
        public readonly string $emptyText,
        public readonly bool $isRunning,
        public readonly Option $output,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, $icon, $badge, $status, $href, $body, standsInChat: true);
    }

    /**
     * The card of the command, with the end of its output, how long it ran, its outcome as the state of its icon and the
     * address of the panel that shows it.
     */
    public static function ofObservation(ProcessObservation $observation, string $href, CarbonInterface $now): self
    {
        $process = $observation->process;
        $outcome = ProcessOutcome::of($process);
        $state = ReaderStateData::of(ProcessOutcome::wordsOf($observation, $now), $outcome->tone());
        $memory = $observation->memory->map(ProcessMemoryData::ofMemory(...));

        $card = new self(
            $process->type->label(),
            $process->name->getOrElse($process->command),
            $process->type->icon(),
            $state,
            self::cardStatusOf($process->status),
            $href,
            $process->command,
            self::emptyTextOf($observation),
            $process->status->is(ProcessStatus::Running),
            $process->output,
        );

        return $card
            ->withValue($outcome->valueOf($observation, $now)->withMemory($memory))
            ->withIconStatus($outcome->iconStatus());
    }

    /**
     * The same card with Stop for who may write in the chat, while the command can be stopped.
     */
    public function withStop(ProcessResource $process): self
    {
        return $this->withWritersAction(self::stopOf($process));
    }

    /**
     * Whether the card is open or ended: open while the command runs.
     */
    private static function cardStatusOf(ProcessStatus $status): RecordCardStatus
    {
        if ($status->isPending()) {
            return RecordCardStatus::Open;
        }

        return RecordCardStatus::Ended;
    }

    /**
     * What stands in for the output while there is none: why a command in the line waits with what runs before it, and for
     * one waited for, that it shows once ended.
     */
    public static function emptyTextOf(ProcessObservation $observation): string
    {
        $process = $observation->process;

        if ($observation->slotHolders !== []) {
            $holders = array_map(
                static fn (QueueSlotHolder $holder): string => $holder->shortLabel(),
                $observation->slotHolders,
            );

            $runningNow = __('chat.command_card.running_now', ['processes' => implode(', ', $holders)]);

            return implode("\n", [...$observation->memoryReason, $runningNow]);
        }

        foreach ($observation->memoryReason as $reason) {
            return $reason;
        }

        $isWaitedFor = $process->status->is(ProcessStatus::Running) && ! $process->source->isInBackground();

        if ($isWaitedFor) {
            return __('chat.command_card.output_when_ended');
        }

        return __('chat.command_card.nothing_printed');
    }

    /**
     * Stop for a background command that runs; none for any other.
     *
     * @param  ProcessResource  $process
     * @return Option<PageActionData>
     */
    public static function stopOf(ProcessResource $process): Option
    {
        $isStoppable = $process->status->isPending() && $process->source->isInBackground();

        if (! $isStoppable) {
            return None::create();
        }

        return new Some(
            PageActionData::ofCommand(__('chat.command_card.stop'), StopProcessCommand::class, $process->id),
        );
    }
}

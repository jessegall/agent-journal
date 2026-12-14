<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Resources\ProcessResource;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
use App\Http\Enums\RecordCardStatus;
use App\Http\Enums\StateTone;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  string  $output
     * @param  string  $emptyText
     * @param  bool  $isRunning
     * @param  Option<PageActionData>  $stop  Stop, for a background command that runs; none for any other
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly string $output,
        public readonly string $emptyText,
        public readonly bool $isRunning,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $stop,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Terminal, $badge, $status, $href, $body);
    }

    /**
     * The card of the command, with the end of its output and the address of the panel that shows it.
     */
    public static function ofProcess(ProcessResource $process, string $href): self
    {
        $isRunning = $process->status->is(ProcessStatus::Running);
        $badge = self::badgeOf($process);
        $emptyText = self::emptyTextOf($process);
        $title = $process->name->getOrElse($process->command);
        $status = self::cardStatusOf($process->status);
        $output = $process->output->getOrElse('');
        $stop = self::stopOf($process);

        return new self(
            __('chat.command_card.label'),
            $title,
            $badge,
            $status,
            $href,
            $output,
            $emptyText,
            $isRunning,
            $stop,
        );
    }

    /**
     * The command's state, in words and a tone.
     */
    private static function badgeOf(ProcessResource $process): ReaderStateData
    {
        $label = self::badgeLabelOf($process->status);
        $tone = self::toneOf($process);

        return ReaderStateData::from(['label' => $label, 'tone' => $tone]);
    }

    /**
     * Whether the card is open or ended: open while the command runs.
     */
    private static function cardStatusOf(ProcessStatus $status): RecordCardStatus
    {
        if ($status->is(ProcessStatus::Running)) {
            return RecordCardStatus::Open;
        }

        return RecordCardStatus::Ended;
    }

    /**
     * The words for the command's state.
     */
    private static function badgeLabelOf(ProcessStatus $status): string
    {
        return match ($status) {
            ProcessStatus::Running => __('chat.command_card.status.running'),
            ProcessStatus::Finished => __('chat.command_card.status.finished'),
            ProcessStatus::Stopped => __('chat.command_card.status.stopped'),
        };
    }

    /**
     * The line that stands in for the output while there is none: for a command waited for, that it shows once ended.
     */
    private static function emptyTextOf(ProcessResource $process): string
    {
        $isWaitedFor = $process->status->is(ProcessStatus::Running) && $process->name->isEmpty();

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
    private static function stopOf(ProcessResource $process): Option
    {
        $isStoppable = $process->status->is(ProcessStatus::Running) && $process->name->isDefined();

        if (! $isStoppable) {
            return None::create();
        }

        return new Some(PageActionData::ofCommand(__('chat.command_card.stop'), StopProcessCommand::class, $process->id));
    }

    /**
     * The tone of the command's state: busy while it runs, good when it ended well, a warning otherwise.
     */
    private static function toneOf(ProcessResource $process): StateTone
    {
        return match (true) {
            $process->status->is(ProcessStatus::Running) => StateTone::Busy,
            $process->exitCode->getOrElse(1) === 0 => StateTone::Good,
            default => StateTone::Warn,
        };
    }
}

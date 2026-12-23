<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Resources\ProjectTransferResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The newest transfer of one direction as its dialog shows it: its title, where it stands, the command to run on the
 * linked machine, the files it would move and the files that cannot be moved.
 */
#[TypeScript]
final class TransferViewData extends JournalData
{
    /**
     * @param  string  $direction
     * @param  string  $title
     * @param  string  $line
     * @param  string  $command
     * @param  list<TransferChoiceData>  $choices
     * @param  list<string>  $unsupported
     */
    public function __construct(
        public readonly string $direction,
        public readonly string $title,
        public readonly string $line,
        #[Present]
        public readonly string $command,
        #[Present]
        #[DataCollectionOf(TransferChoiceData::class)]
        public readonly array $choices,
        #[Present]
        public readonly array $unsupported,
    ) {}

    /**
     * The newest transfer of the direction, or the start of one when there is none.
     *
     * @param  TransferDirection  $direction
     * @param  Option<ProjectTransferResource>  $newest
     * @return self
     */
    public static function of(TransferDirection $direction, Option $newest): self
    {
        $previewed = $newest->filter(self::isPreviewed(...));

        return self::from([
            'direction' => $direction->value,
            'title' => self::titleOf($direction),
            'line' => self::lineOf($newest),
            'command' => self::commandOf($direction, $previewed),
            'choices' => $previewed->map(self::choicesOf(...))->getOrElse([]),
            'unsupported' => $newest->flatMap(self::previewOf(...))->map(self::unsupportedOf(...))->getOrElse([]),
        ]);
    }

    /**
     * Whether the transfer's preview waits for the owner's choice.
     */
    private static function isPreviewed(ProjectTransferResource $transfer): bool
    {
        return $transfer->status->is(ProjectTransferStatus::Previewed);
    }

    /**
     * The dialog's title for the direction.
     */
    private static function titleOf(TransferDirection $direction): string
    {
        return match ($direction) {
            TransferDirection::Send => __('projects.transfer_dialog.title.send'),
            TransferDirection::Get => __('projects.transfer_dialog.title.get'),
        };
    }

    /**
     * Where the newest transfer stands, in words.
     *
     * @param  Option<ProjectTransferResource>  $newest
     * @return string
     */
    private static function lineOf(Option $newest): string
    {
        foreach ($newest as $transfer) {
            return match ($transfer->status) {
                ProjectTransferStatus::Previewing => __('projects.transfer_dialog.line.previewing'),
                ProjectTransferStatus::Previewed => __('projects.transfer_dialog.line.previewed'),
                ProjectTransferStatus::Sending => __('projects.transfer_dialog.line.sending'),
                ProjectTransferStatus::Ready => __('projects.transfer_dialog.line.ready'),
                ProjectTransferStatus::Completed => __('projects.transfer_dialog.line.completed'),
                ProjectTransferStatus::Failed => __('projects.transfer_dialog.line.failed'),
                ProjectTransferStatus::Incomplete => self::incompleteLineOf($transfer),
            };
        }

        return __('projects.transfer_dialog.line.none');
    }

    /**
     * Which files the machine left alone, and how to look again.
     */
    private static function incompleteLineOf(ProjectTransferResource $transfer): string
    {
        $paths = implode(', ', $transfer->leftPaths);

        return __('projects.transfer_dialog.line.incomplete', ['paths' => $paths]);
    }

    /**
     * The command the machine runs next: moving the chosen files once there is a preview, else making one.
     *
     * @param  TransferDirection  $direction
     * @param  Option<ProjectTransferResource>  $previewed
     * @return string
     */
    private static function commandOf(TransferDirection $direction, Option $previewed): string
    {
        foreach ($previewed as $transfer) {
            return __('projects.transfer_dialog.command.move', [
                'direction' => $direction->value,
                'id' => $transfer->id,
            ]);
        }

        return __('projects.transfer_dialog.command.preview', ['direction' => $direction->value]);
    }

    /**
     * Each file the transfer would move, with the action that chooses it or leaves it out.
     *
     * @param  ProjectTransferResource  $transfer
     * @return list<TransferChoiceData>
     */
    private static function choicesOf(ProjectTransferResource $transfer): array
    {
        $chosen = TransferPreviewData::selectedPaths($transfer->chosenPaths, $transfer->direction, $transfer->preview);
        $changes = $transfer->preview
            ->map(static fn (TransferPreviewData $preview): array => $preview->changesToward($transfer->direction))
            ->getOrElse([]);
        $choices = [];

        foreach ($changes as $change) {
            $choices[] = TransferChoiceData::of($transfer, $change, in_array($change->path, $chosen, true));
        }

        return $choices;
    }

    /**
     * The transfer's preview, once made.
     *
     * @param  ProjectTransferResource  $transfer
     * @return Option<TransferPreviewData>
     */
    private static function previewOf(ProjectTransferResource $transfer): Option
    {
        return $transfer->preview;
    }

    /**
     * The files neither side can move.
     *
     * @param  TransferPreviewData  $preview
     * @return list<string>
     */
    private static function unsupportedOf(TransferPreviewData $preview): array
    {
        return $preview->unsupported;
    }
}

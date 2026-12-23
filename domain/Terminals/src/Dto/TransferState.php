<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Enums\TransferStep;
use Domain\Projects\Resources\ProjectTransferResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Where a transfer of a project stands, for a screen that shows it: its direction, its step and its files.
 */
final class TransferState extends JournalDto
{
    /**
     * @param  string  $transferId
     * @param  TransferDirection  $direction
     * @param  TransferStep  $step
     * @param  list<TransferChoice>  $choices
     * @param  list<string>  $unsupported
     */
    public function __construct(
        #[Ulid]
        public readonly string $transferId,
        public readonly TransferDirection $direction,
        public readonly TransferStep $step,
        public readonly array $choices,
        public readonly array $unsupported,
    ) {}

    /**
     * The state of the transfer.
     */
    public static function fromTransfer(ProjectTransferResource $transfer): self
    {
        $step = TransferStep::of($transfer->status);

        $unsupported = $transfer->preview
            ->map(static fn (TransferPreviewData $preview): array => $preview->unsupported)
            ->getOrElse([]);

        if ($step->isNot(TransferStep::Choosing)) {
            return new self($transfer->id, $transfer->direction, $step, [], $unsupported);
        }

        $selected = $transfer->selectedPaths();

        $choices = array_map(
            static fn (TransferChangeData $file): TransferChoice => new TransferChoice(
                $file,
                in_array($file->path, $selected, true),
            ),
            $transfer->previewedChanges(),
        );

        return new self($transfer->id, $transfer->direction, $step, $choices, $unsupported);
    }
}

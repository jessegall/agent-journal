<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Some;
use Domain\Projects\Data\TransferViewData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Enums\TransferStep;
use Domain\Projects\Resources\ProjectTransferResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Where a transfer of a project stands, for a screen that shows it: its direction, its step and its files.
 */
final class TransferState extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $transferId,
        public readonly TransferDirection $direction,
        public readonly TransferStep $step,
        public readonly TransferViewData $view,
    ) {}

    /**
     * The state of the transfer.
     */
    public static function fromTransfer(ProjectTransferResource $transfer): self
    {
        $step = TransferStep::of($transfer->status);
        $view = TransferViewData::of($transfer->direction, new Some($transfer));

        return new self($transfer->id, $transfer->direction, $step, $view);
    }
}

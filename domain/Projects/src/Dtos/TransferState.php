<?php

declare(strict_types=1);

namespace Domain\Projects\Dtos;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\TransferViewData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Enums\TransferStep;
use Domain\Projects\Models\ProjectTransfer;
use PhpOption\Some;

/**
 * Where a transfer of a project stands, for a screen that shows it: its direction, its step and its files.
 */
final class TransferState extends JournalDto
{
    public function __construct(
        public readonly string $transferId,
        public readonly TransferDirection $direction,
        public readonly TransferStep $step,
        public readonly TransferViewData $view,
    ) {}

    /**
     * The state of the transfer.
     */
    public static function fromProjectTransfer(ProjectTransfer $transfer): self
    {
        return new self(
            $transfer->id,
            $transfer->direction,
            TransferStep::of($transfer->status),
            TransferViewData::of($transfer->direction, new Some($transfer)),
        );
    }
}

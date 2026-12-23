<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\TransferChangeData;

/**
 * A changed file in the terminal transfer menu and whether it is chosen.
 */
final class TransferChoice extends JournalDto
{
    public function __construct(public readonly TransferChangeData $change, public readonly bool $isChosen) {}
}

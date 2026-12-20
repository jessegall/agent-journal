<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use Domain\Projects\Attributes\TransfersFiles;
use Domain\Projects\Enums\TransferDirection;

/**
 * Gets the files of the journal on the linked machine.
 */
#[TransfersFiles(TransferDirection::Get)]
#[DialogComponent('components/transfer/TransferDialog')]
final readonly class GetFilesDialog extends TransferDialog {}

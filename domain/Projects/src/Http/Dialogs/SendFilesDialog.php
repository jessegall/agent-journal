<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use Domain\Projects\Attributes\TransfersFiles;
use Domain\Projects\Enums\TransferDirection;

/**
 * Sends the files of the linked machine to the journal.
 */
#[TransfersFiles(TransferDirection::Send)]
#[DialogComponent('components/transfer/TransferDialog')]
final readonly class SendFilesDialog extends TransferDialog {}

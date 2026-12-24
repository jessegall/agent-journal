<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DialogComponent;
use Domain\Projects\Attributes\TransfersFiles;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;

/**
 * Sends the files of the linked machine to the journal.
 */
#[TransfersFiles(TransferDirection::Send)]
#[Policy(Project::class, Authorize::Update)]
#[DialogComponent('components/transfer/TransferDialog')]
final readonly class SendFilesDialog extends TransferDialog {}

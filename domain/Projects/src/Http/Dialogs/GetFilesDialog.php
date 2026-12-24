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
 * Gets the files of the journal on the linked machine.
 */
#[TransfersFiles(TransferDirection::Get)]
#[Policy(Project::class, Authorize::Update)]
#[DialogComponent('components/transfer/TransferDialog')]
final readonly class GetFilesDialog extends TransferDialog {}

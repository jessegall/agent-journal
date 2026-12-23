<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Attributes\TransfersFiles;
use Domain\Projects\Data\TransferViewData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Resources\ProjectTransferResource;
use Override;

/**
 * The newest transfer of one direction between the machine linked to a project and the journal.
 */
abstract readonly class TransferDialog implements PageDialog
{
    final public function __construct(private DialogRequest $request, private ReflectorFactory $reflectors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function content(): TransferViewData
    {
        $project = Project::query()->findOrFail($this->request->recordId());

        $transfers = $this->reflectors->make(static::class)->attribute(TransfersFiles::class);
        $direction = $transfers->direction;

        $newest = $project->firstTransfersToward($direction)
            ->map(static fn (ProjectTransfer $transfer): ProjectTransferResource => $transfer->asResource());

        return TransferViewData::of($direction, $newest);
    }
}

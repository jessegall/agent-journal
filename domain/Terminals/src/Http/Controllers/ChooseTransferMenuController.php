<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Dto\TransferChoice;
use Domain\Terminals\Dto\TransferState;
use Domain\Terminals\Http\Requests\ChooseTransferMenuRequest;
use Domain\Terminals\Menus\TransferMenuReader;

/**
 * Turns around what a row of a transfer's screen stands for: a file that moves or is left out, or the Git history.
 */
final readonly class ChooseTransferMenuController
{
    public function __construct(
        private CurrentActor $current,
        private ProjectsApi $projects,
        private TransferMenuReader $reader,
    ) {}

    /**
     * The transfer's screen with the row turned around.
     */
    public function __invoke(ChooseTransferMenuRequest $request): MenuResponseData
    {
        $project = $request->project();
        $transfer = $request->transfer();
        $isHistory = $request->button() === TransferMenuReader::HISTORY;
        $includesHistory = $request->includesHistory() !== $isHistory;

        foreach ($this->reader->choiceOf($transfer, $request->button()) as $choice) {
            $this->current->actingAs($request->ownerId(), fn () => $this->turnAround($project, $transfer, $choice));
        }

        return $this->reader->transferMenuOf($project, $request->transfer(), $includesHistory)->toMenuResponse();
    }

    /**
     * Leaves a chosen file out of the transfer, and chooses one that was left out.
     */
    private function turnAround(ProjectContract $project, TransferState $transfer, TransferChoice $choice): void
    {
        $isChosen = ! $choice->isChosen;

        $this->projects->chooseTransferFile($project->id, $transfer->transferId, $choice->change->path, $isChosen);
    }
}

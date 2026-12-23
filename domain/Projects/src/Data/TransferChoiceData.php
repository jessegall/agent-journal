<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Resources\ProjectTransferResource;
use Illuminate\Support\Number;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file a transfer would move, as its dialog shows it: its path, what happens to it, its size, whether it is chosen,
 * and the action that chooses it or leaves it out.
 */
#[TypeScript]
final class TransferChoiceData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly string $change,
        public readonly string $size,
        public readonly bool $isChosen,
        public readonly PageActionData $choiceAction,
    ) {}

    /**
     * The change of the transfer, chosen or not, with the action that turns its choice around.
     */
    public static function of(ProjectTransferResource $transfer, TransferChangeData $change, bool $isChosen): self
    {
        return self::from([
            'path' => $change->path,
            'change' => $change->type->label(),
            'size' => Number::fileSize($change->bytes),
            'isChosen' => $isChosen,
            'choiceAction' => self::choiceActionOf($transfer, $change->path, $isChosen),
        ]);
    }

    /**
     * The action that leaves a chosen file out, or chooses another.
     */
    private static function choiceActionOf(
        ProjectTransferResource $transfer,
        string $path,
        bool $isChosen,
    ): PageActionData {
        $label = self::choiceLabelOf($isChosen);
        $isChosenAfter = $isChosen ? 0 : 1;

        return PageActionData::ofCommand($label, ChooseProjectTransferCommand::class, $transfer->projectId, [
            'transfer' => $transfer->id,
            'path' => $path,
            'isChosen' => $isChosenAfter,
        ]);
    }

    /**
     * Leave out for a chosen file, Choose for another.
     */
    private static function choiceLabelOf(bool $isChosen): string
    {
        if ($isChosen) {
            return __('projects.transfer_dialog.leave_out');
        }

        return __('projects.transfer_dialog.choose');
    }
}

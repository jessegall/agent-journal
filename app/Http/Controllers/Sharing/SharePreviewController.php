<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\SaveSharePreviewRequest;
use App\Http\Responses\PageActionResponses;
use App\Records\Contracts\RecordRepository;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the owner's share preview through the bus and returns to the preview page, which shows it.
 */
final readonly class SharePreviewController
{
    #[Dispatches(SaveSharePreviewCommand::class)]
    public function __invoke(
        SaveSharePreviewRequest $request,
        RecordRepository $records,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $root = $request->shareRoot($records);
        $commands->run(new SaveSharePreviewCommand($root, $request->selectedIds()));

        return $responses->back();
    }
}

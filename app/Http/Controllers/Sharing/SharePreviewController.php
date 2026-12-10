<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\SaveSharePreviewRequest;
use App\Http\Resolvers\Sharing\SharePreviewRootResolver;
use App\Http\Responses\PageActionResponder;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the owner's share preview through the bus and returns to the preview page, which shows it.
 *
 * @deprecated
 */
final readonly class SharePreviewController
{
    #[DispatchesCommand(SaveSharePreviewCommand::class)]
    public function __invoke(
        SaveSharePreviewRequest $request,
        SharePreviewRootResolver $root,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new SaveSharePreviewCommand($root->resolve(), $request->selectedIds()));

        return $responses->back();
    }
}

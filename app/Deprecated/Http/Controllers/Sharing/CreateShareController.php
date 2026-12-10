<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Sharing\CreateShareRequest;
use App\Deprecated\Http\Sharing\ShareOpener;
use App\Deprecated\Sharing\Commands\CreateShare\CreateShareCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Confirms the owner's saved preview into a share through the bus and opens the new share's page.
 *
 * @deprecated
 */
final readonly class CreateShareController
{
    #[DispatchesCommand(CreateShareCommand::class)]
    public function __invoke(CreateShareRequest $request, ShareOpener $shares): RedirectResponse
    {
        return $shares->create($request->command());
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Sharing\RefreshShareScopeRequest;
use App\Http\Sharing\ShareOpener;
use App\Sharing\Commands\RefreshShareScope\RefreshShareScopeCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Replaces a share's members with the owner's saved preview through the bus and opens the share's page.
 *
 * @deprecated
 */
final readonly class RefreshShareScopeController
{
    #[DispatchesCommand(RefreshShareScopeCommand::class)]
    public function __invoke(RefreshShareScopeRequest $request, ShareOpener $shares): RedirectResponse
    {
        return $shares->refreshScope($request->command());
    }
}

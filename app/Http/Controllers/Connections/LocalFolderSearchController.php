<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Pages\Projects\Resolvers\InstallationIsLocalResolver;
use App\Http\Responses\PageActionResponses;
use App\Projects\Project\LocalFolderSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class LocalFolderSearchController
{
    public function __construct(
        private InstallationIsLocalResolver $installation,
        private LocalFolderSearch $search,
        private PageActionResponses $responses,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($this->installation->resolve(), 403);

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'not_in:.,..', 'regex:~^[^/\x00-\x1f\x7f]+$~u'],
            'within' => ['nullable', 'string', 'max:1000', 'regex:~^/[^\x00-\x1f\x7f]*$~u'],
        ]);

        $this->search->start($request->string('name')->value(), $request->string('within')->value());

        return $this->responses->back();
    }
}

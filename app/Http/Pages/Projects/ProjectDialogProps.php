<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Enums\PageData;
use App\Http\LivePageProps;
use App\Http\Pages\Projects\Resolvers\GithubAccountResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportItemsResolver;
use App\Http\Projects\LocalFolderSearch;
use App\Installation\Contracts\AppContext;
use App\Projects\ConnectionsOwnerAccess;
use Inertia\ResponseFactory;

/**
 * Supplies the Add project dialog to pages that do not already list projects and folders.
 */
final readonly class ProjectDialogProps
{
    public function __construct(
        private ResponseFactory $inertia,
        private LivePageProps $live,
        private ConnectionsOwnerAccess $access,
        private AppContext $installation,
        private ProjectExportItemsResolver $exports,
        private ProjectExportAttemptResolver $attempt,
        private GithubAccountResolver $github,
        private LocalFolderSearch $search,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function onRequest(): array
    {
        if (! $this->access->isGranted()) {
            return [];
        }

        return [
            'exportItems' => $this->live->mark($this->inertia->optional($this->exports->resolve(...))),
            'exportAttempt' => $this->live->mark($this->inertia->optional($this->attempt->resolve(...))),
            'githubAccount' => $this->live->mark($this->inertia->optional($this->github->resolve(...))),
            ...$this->folderSearch(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function folderSearch(): array
    {
        if ($this->installation->isHosted()) {
            return [];
        }

        $search = $this->live->readOn(PageData::FolderSearch, $this->search->current(...));

        return [PageData::FolderSearch->value => $search];
    }
}

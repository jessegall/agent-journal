<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Http\LivePagePropMarker;
use App\Http\Pages\Projects\Resolvers\GithubAccountResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportItemsResolver;
use App\Projects\ConnectionsOwnerAccess;
use Inertia\ResponseFactory;

/**
 * Supplies the Add project dialog to pages that do not already list projects and folders.
 */
final readonly class ProjectDialogPropProvider
{
    public function __construct(
        private ResponseFactory $inertia,
        private LivePagePropMarker $live,
        private ConnectionsOwnerAccess $access,
        private ProjectExportItemsResolver $exports,
        private ProjectExportAttemptResolver $attempt,
        private GithubAccountResolver $github,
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
        ];
    }
}

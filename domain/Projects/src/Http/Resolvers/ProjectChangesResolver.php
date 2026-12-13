<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\CheckoutChangesData;
use Domain\Projects\Data\ProjectChangesData;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Override;

/**
 * The changed files of each checkout that works in the project the address names, read with Git in its folder.
 *
 * @implements PageResolver<ProjectChangesData>
 */
final readonly class ProjectChangesResolver implements PageResolver
{
    public function __construct(
        private ProjectRequest $request,
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * The changed files of every active checkout of the project.
     */
    #[Override]
    public function resolve(): ProjectChangesData
    {
        $project = $this->request->record();
        $checkouts = [];

        foreach ($project->allWorkingCheckouts() as $checkout) {
            $checkouts[] = $this->changesOf($project, $checkout);
        }

        return ProjectChangesData::from(['checkouts' => $checkouts]);
    }

    /**
     * The files changed in the checkout's folder.
     */
    private function changesOf(Project $project, ProjectCheckout $checkout): CheckoutChangesData
    {
        $storage = $project->getStorage($checkout->storage_id);
        $files = $this->git->changedFiles($this->folderSources->sourceOf($storage));

        return CheckoutChangesData::from(['checkoutId' => $checkout->id, 'files' => $files]);
    }
}

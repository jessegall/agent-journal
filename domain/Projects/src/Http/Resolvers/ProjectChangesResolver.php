<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRecordRequest;
use Domain\Projects\Data\CheckoutChangesData;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Override;

/**
 * The changed files of the one checkout the dialog shows, of the project the address names, read with Git in its folder.
 *
 * @implements PageResolver<CheckoutChangesData>
 */
final readonly class ProjectChangesResolver implements PageResolver
{
    public function __construct(
        private ProjectRequest $request,
        private DialogRecordRequest $dialog,
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): CheckoutChangesData
    {
        $project = $this->request->record();
        $checkout = $project->getWorkingCheckout($this->dialog->recordId());
        $storage = $project->getStorage($checkout->storage_id);
        $files = $this->git->changedFiles($this->folderSources->gitFolderOf($storage->asResource()));

        return CheckoutChangesData::from([
            'checkoutId' => $checkout->id,
            'files' => $files,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Data\CheckoutChangesData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Override;

/**
 * The files one agent changed in its checkout since the last commit, read with Git.
 */
#[Policy(ProjectCheckout::class, Authorize::Read)]
#[DialogComponent('components/checkout/CheckoutChangesDialog')]
final readonly class CheckoutChangesDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CheckoutChangesData
    {
        $checkoutId = $this->request->recordId();
        $project = Project::query()->withCheckout($checkoutId)->firstOrFail();
        $checkout = $project->getWorkingCheckout($checkoutId);
        $storage = $project->getStorage($checkout->storage_id);
        $files = $this->git->changedFiles($this->folderSources->gitFolderOf($storage->asResource()));

        return CheckoutChangesData::from([
            'checkoutId' => $checkout->id,
            'files' => $files,
        ]);
    }
}

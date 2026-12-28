<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Integrations\Data\BranchPickerData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Http\Requests\SetupRepositoryRequest;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Integrations\Support\UserAccess;

/**
 * The preview of the repository the setup's picker chose, read from GitHub with the setup's account.
 */
final readonly class RepositoryPreviewResolver
{
    public function __construct(
        private SetupRepositoryRequest $request,
        private SetupGithubAccountResolver $setup,
        private RepositoryPreviewReader $previews,
        private UserAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * The repository's default branch and the commit at its tip, as GitHub answers now.
     */
    public function preview(): RepositoryPreviewData
    {
        return once(function (): RepositoryPreviewData {
            return $this->previews->previewOf($this->permit(), $this->request->repository());
        });
    }

    /**
     * The field that chooses among every branch of the repository, as GitHub answers now. An empty one has its default
     * branch alone.
     */
    public function branchPicker(): BranchPickerData
    {
        $listed = $this->previews->branchesOf($this->permit(), $this->request->repository());
        $branches = $listed === [] ? [$this->preview()->asBranch()] : $listed;

        return BranchPickerData::from(['branches' => $branches]);
    }

    /**
     * The permit of the user for the account they set up with.
     */
    private function permit(): KeyPermit
    {
        return $this->access->permitFor($this->current->actor(), $this->setup->connectedAccount());
    }
}

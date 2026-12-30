<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\BranchPickerData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\ProviderRead;
use Domain\Integrations\Http\Requests\SetupRepositoryRequest;
use Domain\Integrations\Support\ProviderReadCache;
use Domain\Integrations\Support\UserAccess;

/**
 * The preview of the repository the setup's picker chose, read from GitHub with the setup's account.
 */
final readonly class RepositoryPreviewResolver
{
    public function __construct(
        private SetupRepositoryRequest $request,
        private SetupGithubAccountResolver $setup,
        private ProviderReadCache $reads,
        private UserAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * The repository's default branch and the commit at its tip; none while they are read or could not be.
     *
     * @return Option<RepositoryPreviewData>
     */
    public function preview(): Option
    {
        try {
            return $this->read();
        } catch (DomainRefusal) {
            return new None();
        }
    }

    /**
     * The field that chooses among every branch of the repository. A repository without a list has its default branch
     * alone.
     */
    public function branchPicker(): BranchPickerData
    {
        try {
            $preview = $this->read();
            $listed = $this->reads->get(ProviderRead::Branches, $this->permit(), $this->repository());
        } catch (DomainRefusal $refusal) {
            return BranchPickerData::from([
                'branches' => [],
                'failure' => $refusal->getMessage(),
            ]);
        }

        foreach ($preview as $default) {
            foreach ($listed as $branches) {
                $shown = $branches === [] ? [$default->asBranch()] : $branches;

                return BranchPickerData::from(['branches' => $shown]);
            }
        }

        return BranchPickerData::from([
            'branches' => [],
            'isPending' => true,
        ]);
    }

    /**
     * The repository the setup's picker chose.
     */
    public function repository(): string
    {
        return $this->request->repository();
    }

    /**
     * The broadcasts after which a read for the setup's account has ended.
     *
     * @return list<string>
     */
    public function events(): array
    {
        return $this->reads->eventsOf([$this->setup->connectedAccount()]);
    }

    /**
     * The preview as it is kept; none while it is read.
     *
     * @return Option<RepositoryPreviewData>
     *
     * @throws DomainRefusal
     */
    private function read(): Option
    {
        return $this->reads->get(ProviderRead::Preview, $this->permit(), $this->repository())
            ->map(static fn (array $preview): RepositoryPreviewData => RepositoryPreviewData::from($preview));
    }

    /**
     * The permit of the user for the account they set up with.
     */
    private function permit(): KeyPermit
    {
        return $this->access->permitFor($this->current->actor(), $this->setup->connectedAccount());
    }
}

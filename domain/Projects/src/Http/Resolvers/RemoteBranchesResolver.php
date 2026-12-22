<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\RemoteBranchesData;
use Domain\Projects\Http\Requests\RemoteBranchesRequest;
use Domain\Projects\Support\TransferApplier;
use Override;

/**
 * The branches of the remote a partial reload names, read over the network a clone uses.
 *
 * @implements PageResolver<RemoteBranchesData>
 */
final readonly class RemoteBranchesResolver implements PageResolver
{
    /**
     * The remote.
     */
    public const string REMOTE = 'remote';

    public function __construct(private RemoteBranchesRequest $request, private TransferApplier $applier) {}

    /**
     * The branches of the remote, its default branch first, or why they could not be read.
     */
    #[Override]
    public function resolve(): RemoteBranchesData
    {
        $remote = $this->request->remote();
        $branches = $this->applier->branchesOf($remote);
        $failure = Option::when($branches->isEmpty(), __('projects.pages.setups.new.branches_failure'));

        return RemoteBranchesData::from([
            'remote' => $remote,
            'branches' => $branches->getOrElse([]),
            'failure' => $failure,
        ]);
    }
}

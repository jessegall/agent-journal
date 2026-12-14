<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\ProjectTransfersData;
use Domain\Projects\Data\TransferViewData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\Requests\ProjectRequest;
use Override;

/**
 * The newest transfer of each direction of the project the address names: the command its machine runs next and the
 * files it would move.
 *
 * @implements PageResolver<ProjectTransfersData>
 */
final readonly class ProjectTransfersResolver implements PageResolver
{
    public function __construct(private ProjectRequest $request) {}

    /**
     * Sending first, then getting.
     */
    #[Override]
    public function resolve(): ProjectTransfersData
    {
        $project = $this->request->record();
        $sending = $project->firstTransfersToward(TransferDirection::Send);
        $getting = $project->firstTransfersToward(TransferDirection::Get);

        return ProjectTransfersData::from([
            'transfers' => [
                TransferViewData::of(TransferDirection::Send, $sending),
                TransferViewData::of(TransferDirection::Get, $getting),
            ],
        ]);
    }
}

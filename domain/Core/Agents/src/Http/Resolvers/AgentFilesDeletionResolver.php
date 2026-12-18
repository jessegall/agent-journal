<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Data\DeletionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRecordRequest;
use App\Http\Support\Contracts\AgentFilesDeletionReader;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Override;

/**
 * What would be lost with the files the agent keeps in its own folder, the one the dialog shows.
 *
 * @implements PageResolver<DeletionData>
 */
final readonly class AgentFilesDeletionResolver implements PageResolver
{
    public function __construct(
        private AgentRequest $request,
        private DialogRecordRequest $dialog,
        private AgentFilesDeletionReader $files,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): DeletionData
    {
        $agent = $this->request->record();
        $scratch = ScratchVolume::query()->forActorId($agent->actor_id)->findOrFail($this->dialog->recordId());

        return $this->files->deletionOf($scratch);
    }
}

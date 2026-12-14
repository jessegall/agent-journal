<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Data\DeletionsData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\AgentFilesDeletionReader;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Override;

/**
 * What would be lost with the files the agent keeps in its own folder.
 *
 * @implements PageResolver<DeletionsData>
 */
final readonly class AgentFilesDeletionResolver implements PageResolver
{
    public function __construct(private AgentRequest $request, private AgentFilesDeletionReader $files) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): DeletionsData
    {
        $agent = $this->request->record();
        $scratch = ScratchVolume::query()->ofActorId($agent->actor_id)->option();

        $deletions = [];

        foreach ($scratch as $volume) {
            $deletions[] = $this->files->deletionOf($volume);
        }

        return DeletionsData::from(['deletions' => $deletions]);
    }
}

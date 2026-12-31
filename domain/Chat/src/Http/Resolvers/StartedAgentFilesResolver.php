<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Http\Resolvers\Concerns\ReadsFileEditDetails;
use Domain\Chat\Support\ChatFileChanges;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkFileChanges;
use Override;

/**
 * Reads the files the child agent open in the panel beside a chat changed.
 *
 * @implements PageResolver<list<ChatEditedFileData>>
 */
final readonly class StartedAgentFilesResolver implements PageResolver
{
    use ReadsFileEditDetails;

    public function __construct(
        private StartedAgentRequest $request,
        private AgentsApi $agents,
        private WorkFileChanges $fileChanges,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<ChatEditedFileData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->changes()->rows();
    }

    /**
     * What it changed in files.
     */
    private function changes(): ChatFileChanges
    {
        $filters = AgentFilters::all()->only($this->request->record()->id);
        $changes = $this->agents->findMany($filters, $this->fileChanges)->sole();

        return new ChatFileChanges($changes);
    }
}

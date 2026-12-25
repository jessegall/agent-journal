<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\ChatFileChanges;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\SubagentFileChanges;
use Override;

/**
 * Reads the files the subagent open in the panel beside a chat changed.
 *
 * @implements PageResolver<list<ChatEditedFileData>>
 */
final readonly class SubagentFilesResolver implements PageResolver
{
    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private SubagentFileChanges $fileChanges,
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
     * The changes of the files the viewer opened.
     *
     * @return list<ChatFileEditDetailsData>
     */
    public function details(): array
    {
        $keys = $this->request->fileEditKeys();

        if ($keys === []) {
            return [];
        }

        return $this->changes()->details($keys);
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

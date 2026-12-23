<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The request to give an agent a project, in the project's own folder or a separate copy.
 */
#[Scoped]
final class AddAgentProjectRequest extends ProjectRequest
{
    /**
     * The checks of the project and the folder.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'project' => ['required', 'ulid'],
            'folder' => ['required', Rule::in(array_column(FolderMode::chosen(), 'value'))],
        ];
    }

    /**
     * The agent receiving the checkout.
     */
    public function agent(): AgentContract
    {
        $agent = (string) $this->route('agent');

        return $this->makeApi(AgentsApi::class)->findOrFailById($agent);
    }

    /**
     * The project the agent gets.
     */
    public function projectId(): string
    {
        return $this->string('project')->toString();
    }

    /**
     * The folder the agent gets it in.
     */
    public function checkoutData(): CreateProjectCheckoutData
    {
        return CreateProjectCheckoutData::fromFolderMode(FolderMode::from($this->string('folder')->toString()));
    }
}

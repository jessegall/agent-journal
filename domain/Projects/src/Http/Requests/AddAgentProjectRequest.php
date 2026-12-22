<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The request to give an agent a project, in the project's own folder or a separate copy.
 */
#[Scoped]
final class AddAgentProjectRequest extends FormRequest
{
    /**
     * The checks of the project and the folder.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'project' => ['required', 'ulid'],
            'folder' => ['required', Rule::in(array_column(FolderMode::chosen(), 'value'))],
        ];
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

<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\Concerns\HasNextAddress;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The name of a new project whose files the journal keeps, and where to go once it is created.
 */
final class CreateNewProjectRequest extends FormRequest
{
    use HasNextAddress;

    /**
     * The name is required.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::nextAddressRules(),
            'name' => [
                'required',
                'string',
                'max:120',
            ],
        ];
    }

    /**
     * The project to create: the name given, no folder, and its own Git repository.
     */
    public function projectData(): CreateProjectData
    {
        $name = (string) $this->validated('name');

        return CreateProjectData::newRepository($name);
    }
}

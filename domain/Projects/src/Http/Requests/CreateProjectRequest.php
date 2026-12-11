<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The fields of a new project.
 */
final class CreateProjectRequest extends FormRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:120',
            ],
            'folder' => [
                'required',
                'string',
                'max:400',
            ],
        ];
    }

    /**
     * The name the project is made with.
     */
    public function name(): string
    {
        return $this->string('name')->toString();
    }

    /**
     * The folder the project is made with.
     */
    public function folder(): string
    {
        return $this->string('folder')->toString();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The Projects page's query: the project shown, and the page of its assigned agents and of the others.
 */
final class ProjectsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'shown' => [
                'nullable',
                'string',
                'ulid',
            ],
            'assignedPage' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'otherPage' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'worktreePage' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    public function shown(): string|null
    {
        if ($this->filled('shown')) {
            return $this->string('shown')->toString();
        }

        return null;
    }

    public function assignedPage(): int
    {
        return $this->integer('assignedPage', 1);
    }

    public function otherPage(): int
    {
        return $this->integer('otherPage', 1);
    }

    public function worktreePage(): int
    {
        return $this->integer('worktreePage', 1);
    }
}

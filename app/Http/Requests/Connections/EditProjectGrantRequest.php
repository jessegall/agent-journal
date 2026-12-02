<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Agents\Enums\ProjectAccessSetting;
use App\Projects\Enums\WorkspaceMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The access the owner sets for one agent in one project: off, read only or writable.
 */
final class EditProjectGrantRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'access' => [
                'required',
                Rule::enum(ProjectAccessSetting::class),
            ],
            'mode' => [
                'nullable',
                Rule::enum(WorkspaceMode::class),
            ],
        ];
    }

    public function mode(): WorkspaceMode
    {
        if ($this->filled('mode')) {
            return WorkspaceMode::from($this->string('mode')->value());
        }

        return WorkspaceMode::Direct;
    }

    public function access(): ProjectAccessSetting
    {
        return ProjectAccessSetting::from($this->string('access')->value());
    }
}

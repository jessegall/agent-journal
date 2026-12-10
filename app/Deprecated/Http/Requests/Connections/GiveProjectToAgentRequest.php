<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Connections;

use App\Deprecated\Projects\Enums\WorkspaceMode;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The owner's choice of how an agent works in the project it is given: in the folder itself or in its own worktree.
 *
 * @deprecated
 */
#[Scoped]
final class GiveProjectToAgentRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'mode' => [
                'required',
                Rule::enum(WorkspaceMode::class),
            ],
        ];
    }

    public function mode(): WorkspaceMode
    {
        return WorkspaceMode::from($this->string('mode')->value());
    }
}

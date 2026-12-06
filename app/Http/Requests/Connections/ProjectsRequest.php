<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The Projects page's request: the project its address shows, and the page of its assigned agents and of the others.
 */
#[Scoped]
final class ProjectsRequest extends TargetFormRequest
{
    protected function targetParameter(): string
    {
        return 'project';
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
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

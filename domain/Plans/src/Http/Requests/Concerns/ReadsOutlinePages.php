<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ReadsOptionalInput;
use Domain\Plans\Http\Support\OutlinePageRequest;

/**
 * The outline pages a plan reader asks for in its request: phases_after, and phase with tasks_after and revision.
 */
trait ReadsOutlinePages
{
    use ReadsOptionalInput;

    /**
     * @return array<string, list<string>>
     */
    protected function outlinePageRules(): array
    {
        return [
            'phases_after' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'phase' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'tasks_after' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'revision' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ];
    }

    public function outlinePageRequest(): OutlinePageRequest
    {
        return new OutlinePageRequest(
            phasesAfter: $this->integer('phases_after'),
            phase: $this->optionalInteger('phase'),
            tasksAfter: $this->integer('tasks_after'),
            revision: $this->integer('revision'),
        );
    }
}

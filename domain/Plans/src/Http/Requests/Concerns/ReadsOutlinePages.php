<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ReadsOptionalInput;
use Domain\Plans\Http\Support\OutlinePageRequest;

/**
 * The phase headings and the separate task page of the phase the reader selects.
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
            $this->phaseCursorName() => [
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
            phase: $this->outlinePhase(),
            tasksAfter: $this->integer($this->phaseCursorName()),
            revision: $this->integer('revision'),
        );
    }

    protected function outlinePhase(): int|null
    {
        return $this->optionalInteger('phase');
    }

    private function phaseCursorName(): string
    {
        return OutlinePageRequest::phaseCursor($this->outlinePhase() ?? 0);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Plans\Http\Support\OutlinePageRequest;

/**
 * The phase headings and the separate task page of the phase the reader selects.
 *
 * @deprecated
 */
trait ParsesOutlinePages
{
    use ParsesOptionalInput;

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
            'revision' => [
                'nullable',
                'integer',
                'min:0',
            ],
            ...$this->phaseCursorRules(),
        ];
    }

    /**
     * The rule of the asked phase's task cursor; with no phase asked for there is no cursor to read.
     *
     * @return array<string, list<string>>
     */
    private function phaseCursorRules(): array
    {
        $phase = $this->outlinePhase();

        if ($phase === null) {
            return [];
        }

        $cursor = OutlinePageRequest::phaseCursor($phase);

        return [$cursor => [
            'nullable',
            'integer',
            'min:0',
        ]];
    }

    public function outlinePageRequest(): OutlinePageRequest
    {
        $phase = $this->outlinePhase();
        $phasesAfter = $this->integer('phases_after');
        $tasksAfter = $this->tasksAfter($phase);
        $revision = $this->integer('revision');

        return new OutlinePageRequest($phasesAfter, $phase, $tasksAfter, $revision);
    }

    protected function outlinePhase(): int|null
    {
        return $this->optionalInteger('phase');
    }

    /**
     * Where the phase's task page continues; with no phase asked for, its tasks start at the first.
     */
    private function tasksAfter(int|null $phase = null): int
    {
        if ($phase === null) {
            return 0;
        }

        $cursor = OutlinePageRequest::phaseCursor($phase);

        return $this->integer($cursor);
    }
}

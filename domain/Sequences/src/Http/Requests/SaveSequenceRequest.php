<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Requests;

use App\Deprecated\Http\Requests\Concerns\ParsesSelectedProject;
use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Sequences\Dtos\SequenceEdit;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the sequence editor saves: the name, the version it opened when it edits one, and the steps in order, each
 * with its id, title, when it runs and when it is done.
 *
 * @extends DataFormRequest<SequenceEdit>
 *
 * @deprecated
 */
#[Scoped]
final class SaveSequenceRequest extends DataFormRequest
{
    use ParsesSelectedProject;

    /**
     * A refusal names each field as the form labels it, beside the step it belongs to.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'steps.*.title' => 'step title',
            'steps.*.runs_when' => 'runs when',
            'steps.*.done_when' => 'done when',
        ];
    }

    protected function dataClass(): string
    {
        return SequenceEdit::class;
    }
}

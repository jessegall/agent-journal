<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Requests;

use App\Http\Requests\Concerns\ReadsChosenProject;
use Domain\Sequences\Dtos\SequenceStep;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What the sequence editor saves: the name, the version it opened when it edits one, and the steps in order, each
 * with its id, title, when it runs and when it is done.
 */
final class SaveSequenceRequest extends FormRequest
{
    use ReadsChosenProject;

    public const int TEXT_CHARACTER_LIMIT = 255;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $text = [
            'required',
            'string',
            'max:'.self::TEXT_CHARACTER_LIMIT,
        ];

        return [
            ...$this->projectRules(),
            'name' => $text,
            'version' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'steps' => [
                'present',
                'array',
            ],
            'steps.*.id' => $text,
            'steps.*.title' => $text,
            'steps.*.runs_when' => $text,
            'steps.*.done_when' => $text,
        ];
    }

    public function name(): string
    {
        return $this->string('name')->toString();
    }

    public function openedVersion(): int
    {
        return $this->integer('version');
    }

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

    /**
     * @return list<SequenceStep>
     */
    public function steps(): array
    {
        return array_map($this->stepAt(...), array_keys($this->array('steps')));
    }

    private function stepAt(int|string $place): SequenceStep
    {
        $id = $this->string("steps.{$place}.id")->toString();
        $title = $this->string("steps.{$place}.title")->toString();
        $runsWhen = $this->string("steps.{$place}.runs_when")->toString();
        $doneWhen = $this->string("steps.{$place}.done_when")->toString();

        return new SequenceStep($id, $title, $runsWhen, $doneWhen);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Requests;

use Domain\Sequences\Data\SequenceStepData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Optional;

/**
 * The new-sequence editor's address, which may carry a guided draft to start from: a name, the steps one per line,
 * when each is done, and who drafted it. Nothing of it is saved until the editor is sent.
 *
 * @deprecated
 */
#[Scoped]
final class NewSequenceRequest extends FormRequest
{
    private const int STEPS_CHARACTER_LIMIT = 4000;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $text = [
            'nullable',
            'string',
            'max:'.SequenceStepData::TEXT_CHARACTER_LIMIT,
        ];

        return [
            'name' => $text,
            'steps' => [
                'nullable',
                'string',
                'max:'.self::STEPS_CHARACTER_LIMIT,
            ],
            'doneWhen' => $text,
            'draftedBy' => $text,
        ];
    }

    public function name(): string
    {
        return $this->string('name')->trim()->toString();
    }

    /**
     * The drafted steps' titles, one per line, blank lines left out.
     *
     * @return list<string>
     */
    public function stepTitles(): array
    {
        $lines = explode("\n", $this->string('steps')->toString());
        $titles = array_map(trim(...), $lines);
        $named = array_filter($titles, fn (string $title) => $title !== '');

        return array_values($named);
    }

    public function doneWhen(): string
    {
        return $this->string('doneWhen')->trim()->toString();
    }

    /**
     * The agent that drafted the steps, when the editor opens from a guided draft.
     */
    public function draftedBy(): string|Optional
    {
        if ($this->filled('draftedBy')) {
            return $this->string('draftedBy')->trim()->toString();
        }

        return Optional::create();
    }

    /**
     * The id of the sequence the page's address names, or none on the list or a new sequence's editor.
     */
    public function sequenceId(): string|null
    {
        $sequence = $this->route('sequence');

        if ($this->isSequenceText($sequence)) {
            return $sequence;
        }

        return null;
    }

    /**
     * Whether the page's address opens an editor, of a new sequence or of the named one's steps.
     */
    public function isEditing(): bool
    {
        return $this->routeIs('sequences.new', 'sequences.edit');
    }

    /** @phpstan-assert-if-true string $sequence */
    private function isSequenceText(mixed $sequence): bool
    {
        return is_string($sequence);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What the dialog of a toolkit takes: the mode it opened in, the toolkit it is about, and what is filled in so far.
 */
final class ToolkitEditorRequest extends FormRequest
{
    /**
     * The checks of the dialog's values.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => [
                'in:'.implode(',', [ToolkitEditorData::CREATE, ToolkitEditorData::COPY, ToolkitEditorData::EDIT]),
            ],
            'named' => [
                'nullable',
                'string',
                'max:120',
            ],
            'picks' => [
                'array',
                'max:200',
            ],
            'picks.*' => [
                'string',
                'regex:/^[a-z0-9][a-z0-9-]*@[1-9][0-9]*$/',
            ],
        ];
    }

    /**
     * Whether the dialog changes the toolkit the address names, in place of making a new one.
     */
    public function isEdit(): bool
    {
        return $this->string('mode')->toString() === ToolkitEditorData::EDIT;
    }

    /**
     * The toolkit the dialog copies or edits; none for a new one.
     *
     * @return Option<ToolkitEntry>
     */
    public function toolkit(): Option
    {
        if ($this->string('mode')->toString() === ToolkitEditorData::CREATE) {
            return new None();
        }

        $entryId = (string) $this->route('entry');

        return ToolkitEntry::query()->available()->whereKey($entryId)->option();
    }

    /**
     * The name filled in, without the spaces around it.
     */
    public function named(): string
    {
        return $this->string('named')->trim()->toString();
    }

    /**
     * The toolkits and tools chosen.
     *
     * @return list<EntryReferenceData>
     */
    public function picks(): array
    {
        return array_values(array_map(EntryReferenceData::ofPin(...), array_unique($this->array('picks'))));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use Domain\Toolkits\Data\EntryReferenceData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What the dialog of a toolkit takes: what is filled in so far.
 */
#[Scoped]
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
            'named' => ['nullable', 'string', 'max:120'],
            'picks' => ['array', 'max:200'],
            'picks.*' => ['string', 'regex:/^[a-z0-9][a-z0-9-]*@[1-9][0-9]*$/'],
        ];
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
        return array_values(EntryReferenceData::collect(array_unique($this->array('picks'))));
    }
}

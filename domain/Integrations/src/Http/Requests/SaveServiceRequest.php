<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Data\ActionChoiceData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The name a service gets and the actions of it that were ticked.
 */
#[Scoped]
final class SaveServiceRequest extends FormRequest
{
    /**
     * A service has a name.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'chosen.isAll' => ['required', 'boolean'],
            'chosen.except' => ['array', 'max:5000'],
            'chosen.except.*' => ['string', 'max:300'],
        ];
    }

    /**
     * The ticked actions.
     */
    public function chosen(): ActionChoiceData
    {
        return ActionChoiceData::from($this->array('chosen'));
    }
}

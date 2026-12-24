<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Data\ActionChoiceData;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The name a service gets and the actions of it that were ticked.
 */
#[Scoped]
final class SaveServiceRequest extends IntegrationRequest
{
    /**
     * What the name and the ticks of a service look like.
     */
    public const array RULES = [
        'name' => ['required', 'string', 'max:80'],
        'chosen.isAll' => ['required', 'boolean'],
        'chosen.except' => ['array', 'max:5000'],
        'chosen.except.*' => ['string', 'max:300'],
    ];

    /**
     * A service has a name.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return self::RULES;
    }

    /**
     * The ticked actions.
     */
    public function chosen(): ActionChoiceData
    {
        return ActionChoiceData::from($this->array('chosen'));
    }
}

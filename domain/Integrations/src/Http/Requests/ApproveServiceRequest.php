<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Enums\IntegrationReach;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The name a proposed service gets, the actions of it that were ticked and where it is used.
 */
#[Scoped]
final class ApproveServiceRequest extends IntegrationRequest
{
    /**
     * A service has a name and a place where it is used.
     *
     * @return array<string, list<mixed>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...SaveServiceRequest::RULES,
            'reach' => ['required', Rule::enum(IntegrationReach::class)],
        ];
    }

    /**
     * The name that was typed.
     */
    public function name(): string
    {
        return $this->string('name')->trim()->toString();
    }

    /**
     * The ticked actions.
     */
    public function chosen(): ActionChoiceData
    {
        return ActionChoiceData::from($this->array('chosen'));
    }

    /**
     * Where the service is used.
     */
    public function reach(): IntegrationReach
    {
        return IntegrationReach::from($this->string('reach')->toString());
    }
}

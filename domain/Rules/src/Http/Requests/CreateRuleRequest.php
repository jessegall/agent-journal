<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The fields of a new rule.
 */
final class CreateRuleRequest extends FormRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'text' => [
                'required',
                'string',
                'max:2000',
            ],
        ];
    }

    /**
     * The text the rule is made with.
     */
    public function text(): string
    {
        return $this->string('text')->toString();
    }
}

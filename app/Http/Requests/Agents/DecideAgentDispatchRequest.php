<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's decision on a subagent request, with the digest of exactly the request the owner was shown.
 */
final class DecideAgentDispatchRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'digest' => [
                'required',
                'string',
                'size:64',
            ],
            'actor' => ['prohibited'],
        ];
    }

    public function digest(): string
    {
        return $this->string('digest')->toString();
    }
}

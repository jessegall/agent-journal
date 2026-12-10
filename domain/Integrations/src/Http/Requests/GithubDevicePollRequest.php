<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The public id of one running GitHub sign-in, sent in the body of its exchange or its cancel.
 *
 * @deprecated
 */
#[Scoped]
final class GithubDevicePollRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'attemptId' => ['required', 'string', 'uuid'],
        ];
    }

    public function attemptId(): string
    {
        return $this->string('attemptId')->toString();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The token pasted on a service's token page, with the fingerprint of the reads the page showed.
 */
final class StoreIntegrationTokenRequest extends FormRequest
{
    /**
     * The token is one printable word.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'max:255',
                'regex:/\A[!-~]+\z/',
            ],
        ];
    }

    /**
     * The token.
     */
    public function token(): string
    {
        return $this->string('token')->toString();
    }

    /**
     * The fingerprint of the reads the page showed, as the address signed it.
     */
    public function approval(): string
    {
        return $this->string('approval')->toString();
    }
}

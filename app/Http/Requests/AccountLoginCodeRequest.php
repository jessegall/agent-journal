<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Override;

/**
 * A login the address names, with the code the user pasted back for it.
 */
final class AccountLoginCodeRequest extends AccountLoginRequest
{
    /**
     * The rules of the pasted code.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => [
                'required',
                'string',
                'max:4000',
            ],
        ];
    }

    /**
     * The code the user pasted back.
     */
    public function code(): string
    {
        return $this->string('code')->trim()->toString();
    }
}

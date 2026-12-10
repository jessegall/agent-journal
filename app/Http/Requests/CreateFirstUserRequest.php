<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The journal's first user: a name, an email and a password, confirmed.
 */
final class CreateFirstUserRequest extends FormRequest
{
    /**
     * The rules the first user's name, email and password follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    /**
     * The name the first user gave.
     */
    public function name(): string
    {
        return $this->string('name')->toString();
    }

    /**
     * The email the first user gave.
     */
    public function email(): string
    {
        return $this->string('email')->toString();
    }

    /**
     * The password the first user gave.
     */
    public function password(): string
    {
        return $this->string('password')->toString();
    }
}

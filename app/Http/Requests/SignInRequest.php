<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An email and a password to sign in with, and whether to stay signed in.
 */
final class SignInRequest extends FormRequest
{
    /**
     * The rules the sign-in's email and password follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
            ],
            'password' => [
                'required',
                'string',
            ],
            'remember' => [
                'boolean',
            ],
        ];
    }

    /**
     * The email and password to sign in with.
     *
     * @return array{email: string, password: string}
     */
    public function credentials(): array
    {
        return [
            'email' => $this->string('email')->toString(),
            'password' => $this->string('password')->toString(),
        ];
    }

    /**
     * Whether the user asked to stay signed in.
     */
    public function shouldRemember(): bool
    {
        return $this->boolean('remember');
    }
}
